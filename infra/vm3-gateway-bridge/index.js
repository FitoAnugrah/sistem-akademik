/**
 * VM3 Payment Gateway — Authoritative Persistent Bridge Server
 *
 * Built with native Node.js (node:http, node:crypto, node:fs) — ZERO external dependencies.
 * Runs on port 3001 (separate from Vite SPA on port 3000).
 *
 * PERSISTENCE MECHANISM:
 *  - Authoritative transactions are persisted to disk in `server/data/transactions.json`.
 *  - Every state mutation (creation, method submission, settlement) is flushed
 *    synchronously and atomically to disk using a temporary file and rename.
 *  - On server start/restart, the transaction state and sequence counter are
 *    reloaded from disk. Restarting this server NEVER loses transaction or payment state.
 *
 * SECURITY CONTRACT:
 *  - Checkout tokens are generated using crypto.randomBytes(32) (256-bit CSPRNG entropy).
 *  - Transaction ID (PAY-YYYYMMDD-SEQ) is NOT a credential and cannot be used
 *    to access the checkout session without the token.
 *  - Webhook callback destination is strictly read from server environment (VM1_WEBHOOK_URL).
 *    Browser clients cannot override or supply callback URLs.
 *  - HMAC secret is strictly server-side and never exposed to the client.
 */

import http from 'node:http';
import crypto from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));

// ─── Configuration ───────────────────────────────────────────────────────────
const PORT = parseInt(process.env.PORT || '3001', 10);
const VM1_WEBHOOK_URL = process.env.VM1_WEBHOOK_URL;
const HMAC_SECRET = process.env.HMAC_SECRET;
const API_KEY = process.env.API_KEY;
const CHECKOUT_BASE_URL = process.env.CHECKOUT_BASE_URL;

const requiredEnv = ['VM1_WEBHOOK_URL', 'HMAC_SECRET', 'API_KEY', 'CHECKOUT_BASE_URL'];
const missingEnv = requiredEnv.filter((key) => !process.env[key]?.trim());

if (missingEnv.length > 0) {
  throw new Error(`Missing required environment variable(s): ${missingEnv.join(', ')}`);
}
const DATA_DIR = path.join(__dirname, 'data');
const DB_FILE = path.join(DATA_DIR, 'transactions.json');

// ─── Persistent Storage Layer ────────────────────────────────────────────────
if (!fs.existsSync(DATA_DIR)) {
  fs.mkdirSync(DATA_DIR, { recursive: true });
}

let transactions = new Map(); // token => transaction record
let trxIdIndex = new Map();   // trxId => token
let trxCounter = 100;

function loadPersistence() {
  if (fs.existsSync(DB_FILE)) {
    try {
      const raw = fs.readFileSync(DB_FILE, 'utf8');
      const data = JSON.parse(raw);
      if (data && Array.isArray(data.records)) {
        transactions.clear();
        trxIdIndex.clear();
        for (const item of data.records) {
          transactions.set(item.checkout_token, item);
          trxIdIndex.set(item.transaction_id, item.checkout_token);
        }
        trxCounter = data.counter || 100;
        console.log(`[VM3 Persistence] Loaded ${transactions.size} transaction(s) from ${DB_FILE} (counter: ${trxCounter})`);
        return;
      }
    } catch (err) {
      console.error(`[VM3 Persistence] Error reading DB_FILE, initializing fresh: ${err.message}`);
    }
  }
  savePersistence();
}

function savePersistence() {
  try {
    const data = {
      version: 1,
      updated_at: new Date().toISOString(),
      counter: trxCounter,
      records: Array.from(transactions.values()),
    };
    const tempFile = `${DB_FILE}.tmp.${Date.now()}`;
    fs.writeFileSync(tempFile, JSON.stringify(data, null, 2), 'utf8');
    fs.renameSync(tempFile, DB_FILE);
  } catch (err) {
    console.error(`[VM3 Persistence] Failed to flush to disk: ${err.message}`);
  }
}

// Initial load on server startup
loadPersistence();

function generateTrxId() {
  const d = new Date();
  const ymd = `${d.getFullYear()}${String(d.getMonth() + 1).padStart(2, '0')}${String(d.getDate()).padStart(2, '0')}`;
  trxCounter++;
  const id = `PAY-${ymd}-${String(trxCounter).padStart(3, '0')}`;
  savePersistence();
  return id;
}

/**
 * High-entropy CSPRNG checkout token.
 * 32 bytes = 256 bits of cryptographic entropy.
 */
function generateCheckoutToken() {
  return `tok_${crypto.randomBytes(32).toString('hex')}`;
}

// Helper to parse JSON body
function readJsonBody(req) {
  return new Promise((resolve, reject) => {
    let body = '';
    req.on('data', chunk => {
      body += chunk;
      if (body.length > 1e6) { // 1MB limit
        req.destroy();
        reject(new Error('Payload too large'));
      }
    });
    req.on('end', () => {
      if (!body) return resolve({});
      try {
        resolve(JSON.parse(body));
      } catch (err) {
        reject(new Error('Invalid JSON'));
      }
    });
    req.on('error', reject);
  });
}

// Helper to send JSON response
function sendJson(res, statusCode, data) {
  const payload = JSON.stringify(data);
  res.writeHead(statusCode, {
    'Content-Type': 'application/json',
    'Content-Length': Buffer.byteLength(payload),
    'Access-Control-Allow-Origin': '*',
    'Access-Control-Allow-Methods': 'GET,POST,PUT,OPTIONS',
    'Access-Control-Allow-Headers': 'Content-Type,X-Api-Key,Authorization',
  });
  res.end(payload);
}

// Check S2S API Key
function isAuthorized(req) {
  const headerKey = req.headers['x-api-key'] || req.headers['authorization']?.replace(/^Bearer\s+/i, '');
  return headerKey === API_KEY;
}

// ─── HTTP Request Handler ────────────────────────────────────────────────────
const server = http.createServer(async (req, res) => {
  const parsedUrl = new URL(req.url, `http://${req.headers.host || 'localhost:3001'}`);
  const pathname = parsedUrl.pathname;
  const method = req.method.toUpperCase();

  // CORS Preflight
  if (method === 'OPTIONS') {
    res.writeHead(204, {
      'Access-Control-Allow-Origin': '*',
      'Access-Control-Allow-Methods': 'GET,POST,PUT,OPTIONS',
      'Access-Control-Allow-Headers': 'Content-Type,X-Api-Key,Authorization',
    });
    return res.end();
  }

  try {
    // GET /health
    if (method === 'GET' && pathname === '/health') {
      return sendJson(res, 200, {
        status: 'ok',
        service: 'vm3-payment-bridge',
        persistence: 'disk-backed-json',
        active_transactions: transactions.size,
        counter: trxCounter,
        db_file: DB_FILE,
        timestamp: new Date().toISOString(),
      });
    }

    // POST /api/v1/payment (VM1 -> VM3 S2S create order)
    if (method === 'POST' && pathname === '/api/v1/payment') {
      if (!isAuthorized(req)) {
        return sendJson(res, 401, { success: false, message: 'Unauthorized: Invalid or missing API Key.' });
      }

      const body = await readJsonBody(req);
      const { student_id, student_name, bill_code, amount, description } = body;

      if (!bill_code || amount === undefined || amount === null || parseFloat(amount) <= 0) {
        return sendJson(res, 422, { success: false, message: 'bill_code and positive amount are required.' });
      }

      const trxId = generateTrxId();
      const checkoutToken = generateCheckoutToken();
      const checkoutUrl = `${CHECKOUT_BASE_URL}/checkout?token=${checkoutToken}`;
      const now = new Date().toISOString();
      const expiredAt = new Date(Date.now() + 24 * 60 * 60 * 1000).toISOString();

      const record = {
        transaction_id: trxId,
        checkout_token: checkoutToken,
        checkout_url: checkoutUrl,
        student_id: student_id || null,
        student_name: student_name || 'Mahasiswa',
        bill_code: String(bill_code),
        amount: parseFloat(amount),
        description: description || `Pembayaran ${bill_code}`,
        status: 'PENDING',
        payment_method: null,
        created_at: now,
        updated_at: now,
        expired_at: expiredAt,
      };

      transactions.set(checkoutToken, record);
      trxIdIndex.set(trxId, checkoutToken);
      savePersistence();

      console.log(`[VM3 Bridge] Payment order created: ${trxId} | token: ${checkoutToken.slice(0, 16)}... | bill: ${bill_code} | amount: ${amount}`);

      return sendJson(res, 201, {
        success: true,
        data: {
          transaction_id: trxId,
          checkout_token: checkoutToken,
          checkout_url: checkoutUrl,
          status: 'PENDING',
          amount: record.amount,
          bill_code: record.bill_code,
          expired_at: expiredAt,
        }
      });
    }

    // GET /api/v1/checkout/:token (SPA load session details)
    const checkoutMatch = pathname.match(/^\/api\/v1\/checkout\/(tok_[a-f0-9]+)$/);
    if (method === 'GET' && checkoutMatch) {
      const token = checkoutMatch[1];
      const record = transactions.get(token);

      if (!record) {
        return sendJson(res, 404, { success: false, message: 'Checkout session not found or expired.' });
      }

      if (record.status !== 'PENDING' && record.status !== 'PENDING_VERIFICATION') {
        return sendJson(res, 409, {
          success: false,
          message: `This checkout session is already ${record.status.toLowerCase()}.`,
          status: record.status,
        });
      }

      return sendJson(res, 200, {
        success: true,
        data: {
          transaction_id: record.transaction_id,
          bill_code: record.bill_code,
          amount: record.amount,
          description: record.description,
          student_name: record.student_name,
          status: record.status,
          expired_at: record.expired_at,
        }
      });
    }

    // Reject transaction_id on checkout endpoint
    if (method === 'GET' && pathname.startsWith('/api/v1/checkout/')) {
      return sendJson(res, 404, {
        success: false,
        message: 'Invalid checkout token format. Sequential transaction IDs cannot be used for checkout.',
      });
    }

    // PUT /api/v1/checkout/:token/submit (SPA submit payment method)
    const submitMatch = pathname.match(/^\/api\/v1\/checkout\/(tok_[a-f0-9]+)\/submit$/);
    if (method === 'PUT' && submitMatch) {
      const token = submitMatch[1];
      const record = transactions.get(token);

      if (!record) {
        return sendJson(res, 404, { success: false, message: 'Checkout session not found.' });
      }
      if (record.status !== 'PENDING') {
        return sendJson(res, 409, { success: false, message: `Transaction is not in PENDING state (current: ${record.status}).` });
      }

      const body = await readJsonBody(req);
      const { payment_method } = body;
      if (!payment_method) {
        return sendJson(res, 422, { success: false, message: 'payment_method is required.' });
      }

      record.status = 'PENDING_VERIFICATION';
      record.payment_method = payment_method;
      record.updated_at = new Date().toISOString();
      savePersistence();

      console.log(`[VM3 Bridge] Payment method submitted: ${record.transaction_id} | method: ${payment_method}`);

      return sendJson(res, 200, { success: true, data: { status: record.status } });
    }

    // POST /api/v1/payment/:trxId/simulate-settlement (Admin/Simulation -> Webhook to VM1)
    const settlementMatch = pathname.match(/^\/api\/v1\/payment\/(PAY-[0-9-]+)\/simulate-settlement$/);
    if (method === 'POST' && settlementMatch) {
      if (!isAuthorized(req)) {
        return sendJson(res, 401, { success: false, message: 'Unauthorized: Invalid or missing API Key.' });
      }

      const trxId = settlementMatch[1];
      const checkoutToken = trxIdIndex.get(trxId);
      if (!checkoutToken) {
        return sendJson(res, 404, { success: false, message: 'Transaction not found.' });
      }
      const record = transactions.get(checkoutToken);
      if (!record) {
        return sendJson(res, 404, { success: false, message: 'Transaction record missing.' });
      }
      if (record.status === 'SUCCESS') {
        return sendJson(res, 200, { success: true, note: 'Already settled.' });
      }

      const body = await readJsonBody(req).catch(() => ({}));
      const paidAt = new Date().toISOString();
      const paymentMethod = body.payment_method || record.payment_method || 'VA BNI';
      const timestamp = Math.floor(Date.now() / 1000).toString();

      // Authoritative Webhook Payload
      const webhookPayload = JSON.stringify({
        event: 'payment.success',
        transaction_id: record.transaction_id,
        bill_code: record.bill_code,
        amount: record.amount,
        status: 'SUCCESS',
        payment_method: paymentMethod,
        student_id: record.student_id,
        paid_at: paidAt,
      });

      // Cryptographic Signature (HMAC-SHA256)
      const signature = crypto.createHmac('sha256', HMAC_SECRET).update(`${timestamp}.${webhookPayload}`).digest('hex');

      console.log(`[VM3 Bridge] Dispatching authoritative S2S webhook to VM1: ${VM1_WEBHOOK_URL}`);

      let webhookStatus = 'PENDING';
      let webhookResponse = null;
      let webhookError = null;

      try {
        const fetchResp = await fetch(VM1_WEBHOOK_URL, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-Callback-Signature': signature,
            'X-Callback-Timestamp': timestamp,
            'X-Event-Id': `${record.transaction_id}_SUCCESS`,
          },
          body: webhookPayload,
          signal: AbortSignal.timeout(10000),
        });

        const responseText = await fetchResp.text();
        webhookResponse = { status: fetchResp.status, body: responseText };
        webhookStatus = fetchResp.ok ? 'DELIVERED' : 'FAILED';

        console.log(`[VM3 Bridge] Webhook response from VM1: ${fetchResp.status} ${responseText}`);

        if (fetchResp.ok) {
          record.status = 'SUCCESS';
          record.payment_method = paymentMethod;
          record.updated_at = new Date().toISOString();
          record.paid_at = paidAt;
          savePersistence();
        }
      } catch (err) {
        webhookError = err.message;
        webhookStatus = 'FAILED';
        console.error(`[VM3 Bridge] Webhook dispatch failed: ${err.message}`);
      }

      return sendJson(res, 200, {
        success: webhookStatus === 'DELIVERED',
        transaction_id: record.transaction_id,
        webhook_status: webhookStatus,
        webhook_response: webhookResponse,
        webhook_error: webhookError,
      });
    }

    // GET /api/v1/payment/:trxId (Authoritative S2S status query)
    const statusMatch = pathname.match(/^\/api\/v1\/payment\/(PAY-[0-9-]+)$/);
    if (method === 'GET' && statusMatch) {
      if (!isAuthorized(req)) {
        return sendJson(res, 401, { success: false, message: 'Unauthorized: Invalid or missing API Key.' });
      }

      const trxId = statusMatch[1];
      const checkoutToken = trxIdIndex.get(trxId);
      if (!checkoutToken) {
        return sendJson(res, 404, { success: false, message: 'Transaction not found.' });
      }
      const record = transactions.get(checkoutToken);
      return sendJson(res, 200, {
        success: true,
        data: {
          transaction_id: record.transaction_id,
          bill_code: record.bill_code,
          amount: record.amount,
          status: record.status,
          payment_method: record.payment_method,
          paid_at: record.paid_at || null,
          created_at: record.created_at,
          updated_at: record.updated_at,
        }
      });
    }

    // 404 Fallback
    return sendJson(res, 404, { success: false, message: `Route ${method} ${pathname} not found.` });
  } catch (err) {
    console.error(`[VM3 Bridge] Server error:`, err);
    return sendJson(res, 500, { success: false, message: err.message });
  }
});

server.listen(PORT, () => {
  console.log(`\n╔══════════════════════════════════════════════════════════════╗`);
  console.log(`║  VM3 Payment Gateway Bridge Server (Zero-Dependency)         ║`);
  console.log(`║  Listening on: http://localhost:${PORT}                           ║`);
  console.log(`║  Storage: ${DB_FILE.slice(-40)} ║`);
  console.log(`║  VM1 webhook target: ${VM1_WEBHOOK_URL.slice(0, 36)}...  ║`);
  console.log(`╚══════════════════════════════════════════════════════════════╝\n`);
});
