"use client";

import React, { useState } from "react";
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
  CheckCircle2,
  ArrowRight,
} from "lucide-react";
import { useAuth, getApiErrorMessage } from "@/lib/auth/session";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { cn } from "@/lib/utils";

const resetSchema = z
  .object({
    token: z.string().min(1, "Token pemulihan tidak valid atau kosong"),
    email: z.string().email("Format email tidak valid"),
    password: z
      .string()
      .min(8, "Kata sandi minimal 8 karakter")
      .max(100, "Terlalu panjang"),
    password_confirmation: z.string().min(1, "Konfirmasi kata sandi wajib diisi"),
  })
  .refine((data) => data.password === data.password_confirmation, {
    message: "Konfirmasi kata sandi tidak cocok",
    path: ["password_confirmation"],
  });

type ResetFormValues = z.infer<typeof resetSchema>;

function ResetPasswordForm() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const token = searchParams.get("token") ?? "";
  const email = searchParams.get("email") ?? "";

  const { resetPassword } = useAuth();
  const [showPassword, setShowPassword] = useState(false);
  const [successMessage, setSuccessMessage] = useState<string | null>(null);
  const [serverError, setServerError] = useState<string | null>(null);

  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<ResetFormValues>({
    resolver: zodResolver(resetSchema),
    defaultValues: {
      token,
      email,
      password: "",
      password_confirmation: "",
    },
  });

  const onSubmit = async (data: ResetFormValues) => {
    setServerError(null);

    try {
      const msg = await resetPassword(data);
      setSuccessMessage(msg);
    } catch (err: unknown) {
      setServerError(getApiErrorMessage(err));
    }
  };

  return (
    <div className="flex min-h-[100dvh] w-full flex-col items-center justify-center p-4 sm:p-8 bg-background font-sans antialiased">
      {/* Brand icon */}
      <div className="mb-6 flex items-center gap-2.5">
        <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-primary text-primary-foreground shadow-md">
          <GraduationCap className="h-6 w-6" aria-hidden="true" />
        </div>
        <span className="text-xl font-bold tracking-tight text-foreground">
          Academic Portal
        </span>
      </div>

      <div className="w-full max-w-md rounded-2xl border border-border/70 bg-card p-6 sm:p-8 shadow-sm">
        <div className="mb-6 space-y-1.5">
          <h1 className="text-2xl font-bold tracking-tight text-foreground">
            Atur Ulang Kata Sandi
          </h1>
          <p className="text-sm text-muted-foreground leading-relaxed">
            Buat kata sandi baru yang kuat untuk mengamankan akun Anda.
          </p>
        </div>

        {/* Success Alert */}
        {successMessage && (
          <div
            className="mb-6 flex flex-col gap-3 rounded-lg border border-emerald-500/40 bg-emerald-500/10 p-4 text-sm text-emerald-700 dark:text-emerald-400"
            role="status"
          >
            <div className="flex items-start gap-2.5">
              <CheckCircle2 className="mt-0.5 h-5 w-5 shrink-0" />
              <div>
                <strong className="font-semibold">Berhasil Diatur Ulang</strong>
                <p className="text-xs mt-1 leading-relaxed opacity-90">
                  {successMessage}
                </p>
              </div>
            </div>
            <Button
              type="button"
              onClick={() => router.push("/login")}
              className="mt-2 w-full h-10 text-xs font-semibold"
            >
              Masuk Sekarang
              <ArrowRight className="ml-1.5 h-3.5 w-3.5" />
            </Button>
          </div>
        )}

        {/* Server Error Alert */}
        {serverError && (
          <div
            className="mb-5 flex items-start gap-2.5 rounded-lg border border-destructive/40 bg-destructive/10 p-3 text-sm text-destructive"
            role="alert"
          >
            <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" />
            <span>{serverError}</span>
          </div>
        )}

        {!successMessage && (
          <form onSubmit={handleSubmit(onSubmit)} noValidate className="space-y-4">
            {/* Hidden token field */}
            <input type="hidden" {...register("token")} />

            {/* Email field */}
            <div className="space-y-1.5">
              <Label htmlFor="email" className="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                Email Terdaftar
              </Label>
              <Input
                id="email"
                type="email"
                autoComplete="email"
                readOnly={!!email}
                aria-invalid={!!errors.email}
                disabled={isSubmitting}
                {...register("email")}
                className={cn(
                  "h-11 rounded-lg",
                  email && "bg-muted cursor-not-allowed opacity-80"
                )}
              />
              {errors.email && (
                <p className="text-xs text-destructive">{errors.email.message}</p>
              )}
            </div>

            {/* New Password */}
            <div className="space-y-1.5">
              <Label htmlFor="password" className="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                Kata Sandi Baru
              </Label>
              <div className="relative">
                <Input
                  id="password"
                  type={showPassword ? "text" : "password"}
                  autoComplete="new-password"
                  placeholder="Minimal 8 karakter"
                  aria-invalid={!!errors.password}
                  disabled={isSubmitting}
                  {...register("password")}
                  className="h-11 pr-10 rounded-lg"
                />
                <button
                  type="button"
                  onClick={() => setShowPassword(!showPassword)}
                  aria-label={showPassword ? "Sembunyikan" : "Tampilkan"}
                  className="absolute right-3 top-1/2 -translate-y-1/2 text-muted-foreground hover:text-foreground focus:outline-none"
                  tabIndex={-1}
                >
                  {showPassword ? (
                    <EyeOff className="h-4 w-4" />
                  ) : (
                    <Eye className="h-4 w-4" />
                  )}
                </button>
              </div>
              {errors.password && (
                <p className="text-xs text-destructive">{errors.password.message}</p>
              )}
            </div>

            {/* Confirm Password */}
            <div className="space-y-1.5">
              <Label htmlFor="password_confirmation" className="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                Konfirmasi Kata Sandi Baru
              </Label>
              <Input
                id="password_confirmation"
                type={showPassword ? "text" : "password"}
                autoComplete="new-password"
                placeholder="Ulangi kata sandi baru"
                aria-invalid={!!errors.password_confirmation}
                disabled={isSubmitting}
                {...register("password_confirmation")}
                className="h-11 rounded-lg"
              />
              {errors.password_confirmation && (
                <p className="text-xs text-destructive">
                  {errors.password_confirmation.message}
                </p>
              )}
            </div>

            <Button
              type="submit"
              size="lg"
              className="w-full h-11 text-sm font-semibold rounded-lg shadow-sm"
              disabled={isSubmitting}
            >
              {isSubmitting && (
                <Loader2 className="mr-2 h-4 w-4 animate-spin" aria-hidden="true" />
              )}
              {isSubmitting ? "Menyimpan..." : "Simpan Kata Sandi Baru"}
            </Button>
          </form>
        )}

        <div className="mt-6 border-t border-border/50 pt-4 text-center">
          <Link
            href="/login"
            className="text-xs font-medium text-muted-foreground hover:text-foreground transition-colors"
          >
            Batal dan kembali ke halaman masuk
          </Link>
        </div>
      </div>
    </div>
  );
}

export default function ResetPasswordPage() {
  return (
    <React.Suspense
      fallback={
        <div className="min-h-[100dvh] flex items-center justify-center bg-background">
          <Loader2 className="h-8 w-8 animate-spin text-primary" aria-label="Memuat..." />
        </div>
      }
    >
      <ResetPasswordForm />
    </React.Suspense>
  );
}
