"use client";

import React, { useEffect, useState } from "react";
import Link from "next/link";
import { useRouter, useSearchParams } from "next/navigation";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import {
  GraduationCap,
  Eye,
  EyeOff,
  AlertCircle,
  Loader2,
  ShieldCheck,
  CheckCircle2,
} from "lucide-react";
import { useAuth, getApiErrorMessage } from "@/lib/auth/session";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { cn } from "@/lib/utils";

// ============================================================
// Schema
// ============================================================

const loginSchema = z.object({
  email: z
    .string()
    .min(1, "Email atau NIM wajib diisi")
    .max(255, "Terlalu panjang"),
  password: z
    .string()
    .min(1, "Kata sandi wajib diisi")
    .min(8, "Kata sandi minimal 8 karakter"),
  remember: z.boolean().optional(),
});

type LoginFormValues = z.infer<typeof loginSchema>;

// ============================================================
// Login Form Component
// ============================================================

function LoginForm() {
  const { login, status } = useAuth();
  const router = useRouter();
  const searchParams = useSearchParams();
  const redirectTo = searchParams.get("redirect") ?? "/dashboard";

  const [showPassword, setShowPassword] = useState(false);
  const [serverError, setServerError] = useState<string | null>(null);
  const [isRateLimited, setIsRateLimited] = useState(false);
  const [isSuccess, setIsSuccess] = useState(false);

  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<LoginFormValues>({
    resolver: zodResolver(loginSchema),
    defaultValues: {
      email: "",
      password: "",
      remember: false,
    },
  });

  // Redirect if already authenticated
  useEffect(() => {
    if (status === "authenticated") {
      router.replace(redirectTo);
    }
  }, [status, router, redirectTo]);

  const onSubmit = async (data: LoginFormValues) => {
    setServerError(null);
    setIsRateLimited(false);

    try {
      await login(data);
      setIsSuccess(true);
      router.replace(redirectTo);
    } catch (err: unknown) {
      const msg = getApiErrorMessage(err);
      if (
        msg.toLowerCase().includes("terlalu banyak") ||
        msg.toLowerCase().includes("banyak percobaan")
      ) {
        setIsRateLimited(true);
      }
      setServerError(msg);
    }
  };

  const isLoading = isSubmitting || status === "loading";

  return (
    <div className="flex min-h-[100dvh] w-full bg-background font-sans antialiased">
      {/* === Left panel: Editorial brand visual (desktop only >= 1024px) === */}
      <div className="relative hidden lg:flex lg:w-1/2 xl:w-[52%] flex-col justify-between overflow-hidden bg-slate-950 p-12 text-slate-100 selection:bg-primary selection:text-primary-foreground">
        {/* Background gradient & geometric motif */}
        <div
          className="absolute inset-0 bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950/40"
          aria-hidden="true"
        />

        {/* Subtle geometric pattern backdrop */}
        <div
          className="absolute inset-0 opacity-[0.05] pointer-events-none"
          style={{
            backgroundImage:
              "radial-gradient(circle at 25px 25px, white 2%, transparent 0%), linear-gradient(to right, rgba(255,255,255,0.08) 1px, transparent 1px), linear-gradient(to bottom, rgba(255,255,255,0.08) 1px, transparent 1px)",
            backgroundSize: "50px 50px, 100px 100px, 100px 100px",
          }}
          aria-hidden="true"
        />

        {/* Top brand header */}
        <div className="relative z-10 flex items-center gap-3">
          <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-primary text-primary-foreground shadow-lg shadow-primary/20">
            <GraduationCap className="h-5 w-5" aria-hidden="true" />
          </div>
          <span className="text-base font-medium tracking-tight text-slate-200">
            Academic Portal
          </span>
        </div>

        {/* Center narrative / headline */}
        <div className="relative z-10 max-w-lg space-y-6">
          <div className="inline-flex items-center gap-2 rounded-full border border-slate-700/60 bg-slate-900/60 px-3 py-1 text-xs font-medium text-slate-300 backdrop-blur-sm">
            <span className="h-1.5 w-1.5 rounded-full bg-emerald-400" />
            Tahun Akademik 2026/2027 Aktif
          </div>

          <div className="space-y-3">
            <h1 className="text-4xl font-bold tracking-tight text-white xl:text-5xl">
              Sistem Informasi Akademik
            </h1>
            <p className="text-base leading-relaxed text-slate-400">
              Portal Layanan Terpadu Civitas Academica — kelola rencana studi
              (KRS), pantau jadwal perkuliahan, akses transkrip nilai, dan
              pembayaran biaya kuliah secara aman dan terintegrasi.
            </p>
          </div>

          {/* Value pillars */}
          <div className="grid grid-cols-2 gap-3 pt-2">
            {[
              { title: "KRS Otomatis", desc: "Validasi prasyarat & kapasitas" },
              { title: "Keamanan Tinggi", desc: "Sesi login terenkripsi & terlindungi" },
              { title: "Status Real-time", desc: "Jadwal & notifikasi dosen" },
              { title: "Dokumen Sah", desc: "Unduh KHS & surat resmi" },
            ].map((pillar) => (
              <div
                key={pillar.title}
                className="rounded-lg border border-slate-800/80 bg-slate-900/40 p-3 backdrop-blur-sm"
              >
                <div className="text-xs font-semibold text-slate-200">
                  {pillar.title}
                </div>
                <div className="text-[11px] text-slate-400">{pillar.desc}</div>
              </div>
            ))}
          </div>
        </div>

        {/* Bottom footer badge */}
        <div className="relative z-10 flex items-center justify-between border-t border-slate-800/60 pt-6 text-xs text-slate-500">
          <span>&copy; 2026 Academic Portal. Hak Cipta Dilindungi.</span>
          <span className="flex items-center gap-1.5 text-slate-400">
            <ShieldCheck className="h-4 w-4 text-emerald-400" />
            Enkripsi 256-bit
          </span>
        </div>
      </div>

      {/* === Right panel: Login form (Centered on Mobile & Desktop) === */}
      <div className="flex flex-1 flex-col items-center justify-center p-4 sm:p-8 lg:p-12">
        {/* Mobile brand header */}
        <div className="mb-6 flex items-center gap-2.5 lg:hidden">
          <div className="flex h-9 w-9 items-center justify-center rounded-lg bg-primary text-primary-foreground shadow-md">
            <GraduationCap className="h-5 w-5" aria-hidden="true" />
          </div>
          <span className="text-lg font-semibold tracking-tight">
            Academic Portal
          </span>
        </div>

        {/* Main form card container */}
        <div className="w-full max-w-sm sm:max-w-md rounded-2xl border border-border/70 bg-card p-6 sm:p-8 shadow-sm">
          {/* Card Header */}
          <div className="mb-6 space-y-1.5">
            <h2 className="text-2xl font-bold tracking-tight text-foreground">
              Masuk ke Akun
            </h2>
            <p className="text-sm text-muted-foreground">
              Gunakan email atau Nomor Induk Mahasiswa (NIM) Anda.
            </p>
          </div>

          {/* Success state banner */}
          {isSuccess && (
            <div
              className="mb-5 flex items-center gap-2.5 rounded-lg border border-emerald-500/30 bg-emerald-500/10 p-3 text-sm text-emerald-600 dark:text-emerald-400"
              role="status"
            >
              <CheckCircle2 className="h-4 w-4 shrink-0" />
              <span>Autentikasi berhasil. Mengalihkan...</span>
            </div>
          )}

          {/* Rate limit warning banner */}
          {isRateLimited && (
            <div
              className="mb-5 flex items-start gap-3 rounded-lg border border-amber-500/40 bg-amber-500/10 p-3 text-sm text-amber-700 dark:text-amber-400"
              role="alert"
            >
              <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" />
              <div>
                <strong className="font-semibold">Terlalu banyak percobaan.</strong>
                <p className="text-xs mt-0.5 opacity-90">
                  Akses dibatasi sementara demi keamanan akun. Coba kembali dalam 1 menit.
                </p>
              </div>
            </div>
          )}

          {/* Server error alert */}
          {serverError && !isRateLimited && (
            <div
              className="mb-5 flex items-start gap-2.5 rounded-lg border border-destructive/40 bg-destructive/10 p-3 text-sm text-destructive"
              role="alert"
            >
              <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" />
              <span>{serverError}</span>
            </div>
          )}

          {/* Login Form */}
          <form
            id="login-form"
            onSubmit={handleSubmit(onSubmit)}
            noValidate
            className="space-y-4"
          >
            {/* Email / NIM Field */}
            <div className="space-y-1.5">
              <Label htmlFor="email" className="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                Email atau NIM
              </Label>
              <Input
                id="email"
                type="text"
                autoComplete="username email"
                placeholder="misal: 202401001 atau user@kampus.ac.id"
                aria-invalid={!!errors.email}
                aria-describedby={errors.email ? "email-error" : undefined}
                disabled={isLoading || isRateLimited}
                {...register("email")}
                className={cn(
                  "h-11 rounded-lg transition-colors focus-visible:ring-2",
                  errors.email && "border-destructive focus-visible:ring-destructive"
                )}
              />
              {errors.email && (
                <p id="email-error" className="text-xs text-destructive" role="alert">
                  {errors.email.message}
                </p>
              )}
            </div>

            {/* Password Field */}
            <div className="space-y-1.5">
              <Label htmlFor="password" className="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                Kata Sandi
              </Label>
              <div className="relative">
                <Input
                  id="password"
                  type={showPassword ? "text" : "password"}
                  autoComplete="current-password"
                  placeholder="••••••••"
                  aria-invalid={!!errors.password}
                  aria-describedby={errors.password ? "password-error" : undefined}
                  disabled={isLoading || isRateLimited}
                  {...register("password")}
                  className={cn(
                    "h-11 pr-10 rounded-lg transition-colors focus-visible:ring-2",
                    errors.password && "border-destructive focus-visible:ring-destructive"
                  )}
                />
                <button
                  type="button"
                  onClick={() => setShowPassword(!showPassword)}
                  aria-label={showPassword ? "Sembunyikan kata sandi" : "Tampilkan kata sandi"}
                  className="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground focus:outline-none"
                  tabIndex={-1}
                >
                  {showPassword ? (
                    <EyeOff className="h-4 w-4" aria-hidden="true" />
                  ) : (
                    <Eye className="h-4 w-4" aria-hidden="true" />
                  )}
                </button>
              </div>
              {errors.password && (
                <p id="password-error" className="text-xs text-destructive" role="alert">
                  {errors.password.message}
                </p>
              )}
            </div>

            {/* Remember Me & Forgot Password Row */}
            <div className="flex items-center justify-between pt-1">
              <div className="flex items-center gap-2">
                <input
                  id="remember"
                  type="checkbox"
                  className="h-4 w-4 rounded border-input text-primary accent-primary focus:ring-primary"
                  {...register("remember")}
                />
                <Label htmlFor="remember" className="text-xs font-normal text-muted-foreground cursor-pointer select-none">
                  Ingat saya
                </Label>
              </div>
              <Link
                href="/forgot-password"
                className="text-xs font-medium text-primary hover:underline hover:text-primary/90 focus:outline-none focus:underline"
              >
                Lupa kata sandi?
              </Link>
            </div>

            {/* Submit CTA Button */}
            <Button
              type="submit"
              size="lg"
              className="w-full h-11 text-sm font-semibold rounded-lg shadow-sm"
              disabled={isLoading || isRateLimited || isSuccess}
              id="login-submit"
            >
              {isLoading && (
                <Loader2 className="mr-2 h-4 w-4 animate-spin" aria-hidden="true" />
              )}
              {isLoading ? "Memverifikasi..." : isSuccess ? "Berhasil Masuk" : "Masuk ke Akun"}
            </Button>
          </form>

          {/* Secure connection footnote */}
          <div className="mt-6 border-t border-border/50 pt-4 text-center">
            <div className="inline-flex items-center gap-1.5 text-[11px] text-muted-foreground">
              <ShieldCheck className="h-3.5 w-3.5 text-emerald-500" aria-hidden="true" />
              <span>Koneksi Aman Dilindungi (HttpOnly Cookie & CSRF)</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}

// ============================================================
// Page Export with Suspense
// ============================================================

export default function LoginPage() {
  return (
    <React.Suspense
      fallback={
        <div className="min-h-[100dvh] flex items-center justify-center bg-background">
          <Loader2 className="h-8 w-8 animate-spin text-primary" aria-label="Memuat..." />
        </div>
      }
    >
      <LoginForm />
    </React.Suspense>
  );
}
