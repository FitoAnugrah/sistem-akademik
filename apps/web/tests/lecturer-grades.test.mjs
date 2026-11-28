import test from "node:test";
import assert from "node:assert/strict";
import fs from "node:fs";
import path from "node:path";
import { fileURLToPath } from "node:url";

import { normalizeClassGradesResponse } from "../lib/api/grades-parser.ts";

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const webRoot = path.resolve(__dirname, "..");

test.describe("Lecturer Class Grades Response Parsing", () => {
  test("parses array of LecturerClassGradeResource items accurately", () => {
    const apiPayload = [
      {
        student_id: "stu-1",
        nim: "DEMO-2026001",
        full_name: "Mahasiswa Demo",
        grade_id: "grd-1",
        numeric_value: 88,
        letter_value: "A",
        grade_point: 4,
        status: "published",
        published_at: "2026-06-25T14:00:00.000000Z",
      },
      {
        student_id: "stu-2",
        nim: "DEMO-2026002",
        full_name: "Mahasiswa Draft",
        grade_id: null,
        numeric_value: null,
        letter_value: null,
        grade_point: null,
        status: "not_entered",
        published_at: null,
      },
    ];

    const rows = normalizeClassGradesResponse(apiPayload);
    assert.equal(rows.length, 2);
    assert.equal(rows[0].nim, "DEMO-2026001");
    assert.equal(rows[0].status, "published");
    assert.equal(rows[0].numeric_value, 88);
    assert.equal(rows[1].status, "not_entered");
    assert.equal(rows[1].published_at, null);
  });

  test("returns empty array for empty or non-array payloads", () => {
    assert.deepEqual(normalizeClassGradesResponse([]), []);
    assert.deepEqual(normalizeClassGradesResponse(null), []);
    assert.deepEqual(normalizeClassGradesResponse(undefined), []);
    assert.deepEqual(normalizeClassGradesResponse({ students: [] }), []);
  });

  test("lecturer/classes/page.tsx consumes ClassGradeRow[] directly instead of .students", () => {
    const pageSource = fs.readFileSync(
      path.join(webRoot, "app", "(app)", "lecturer", "classes", "page.tsx"),
      "utf8"
    );
    assert.ok(!pageSource.includes("gradesQuery.data?.students"));
  });
});
