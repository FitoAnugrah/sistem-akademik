"use client";

import React, { useState } from "react";
import Link from "next/link";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import {
  GraduationCap,
  ArrowLeft,
  Mail,
  AlertCircle,
  Loader2,
  CheckCircle2,
} from "lucide-react";
import { useAuth, getApiErrorMessage } from "@/lib/auth/session";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { cn } from "@/lib/utils";

const forgotSchema = z.object({
  email: z
    .string()
    .min(1, "Email wajib diisi")
    .email("Format email tidak valid"),
});

type ForgotFormValues = z.infer<typeof forgotSchema>;

export default function ForgotPasswordPage() {
  const { forgotPassword } = useAuth();
  const [successMessage, setSuccessMessage] = useState<string | null>(null);
  const [serverError, setServerError] = useState<string | null>(null);
  const [isRateLimited, setIsRateLimited] = useState(false);

  const {
    register,
    handleSubmit,
    formState: { errors, isSubmitting },
  } = useForm<ForgotFormValues>({
    resolver: zodResolver(forgotSchema),
    defaultValues: {
      email: "",
    },
  });

  const onSubmit = async (data: ForgotFormValues) => {
    setServerError(null);
    setSuccessMessage(null);
    setIsRateLimited(false);

    try {
      const msg = await forgotPassword(data.email);
      setSuccessMessage(msg);
    } catch (err: unknown) {
      const msg = getApiErrorMessage(err);
      if (msg.toLowerCase().includes("terlalu banyak")) {
        setIsRateLimited(true);
      }
      setServerError(msg);
    }
  };

  return (
    <div className="flex min-h-[100dvh] w-full flex-col items-center justify-center p-4 sm:p-8 bg-background font-sans antialiased">
      {/* Brand Icon */}
      <div className="mb-6 flex items-center gap-2.5">
        <div className="flex h-10 w-10 items-center justify-center rounded-xl bg-primary text-primary-foreground shadow-md">
          <GraduationCap className="h-6 w-6" aria-hidden="true" />
        </div>
        <span className="text-xl font-bold tracking-tight text-foreground">
          Academic Portal
        </span>
      </div>

      {/* Main card */}
      <div className="w-full max-w-md rounded-2xl border border-border/70 bg-card p-6 sm:p-8 shadow-sm">
        <div className="mb-6 space-y-1.5">
          <h1 className="text-2xl font-bold tracking-tight text-foreground">
            Lupa Kata Sandi?
          </h1>
          <p className="text-sm text-muted-foreground leading-relaxed">
            Masukkan alamat email institusi yang terdaftar. Kami akan mengirimkan
            tautan untuk mengatur ulang kata sandi Anda.
          </p>
        </div>

        {/* Success Alert */}
        {successMessage && (
          <div
            className="mb-6 flex items-start gap-3 rounded-lg border border-emerald-500/40 bg-emerald-500/10 p-4 text-sm text-emerald-700 dark:text-emerald-400"
            role="status"
          >
            <CheckCircle2 className="mt-0.5 h-5 w-5 shrink-0" aria-hidden="true" />
            <div className="space-y-1">
              <strong className="font-semibold">Tautan Terkirim</strong>
              <p className="text-xs leading-relaxed opacity-90">
                {successMessage} Periksa folder kotak masuk atau spam email Anda.
              </p>
            </div>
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
              <strong className="font-semibold">Permintaan Dibatasi.</strong>
              <p className="text-xs mt-0.5 opacity-90">
                Terlalu banyak permintaan reset kata sandi. Coba lagi dalam 1 menit.
              </p>
            </div>
          </div>
        )}

        {/* Server error */}
        {serverError && !isRateLimited && (
          <div
            className="mb-5 flex items-start gap-2.5 rounded-lg border border-destructive/40 bg-destructive/10 p-3 text-sm text-destructive"
            role="alert"
          >
            <AlertCircle className="mt-0.5 h-4 w-4 shrink-0" />
            <span>{serverError}</span>
          </div>
        )}

        {/* Request Form */}
        {!successMessage ? (
          <form onSubmit={handleSubmit(onSubmit)} noValidate className="space-y-4">
            <div className="space-y-1.5">
              <Label htmlFor="email" className="text-xs font-semibold uppercase tracking-wider text-muted-foreground">
                Email Institusi
              </Label>
              <div className="relative">
                <Input
                  id="email"
                  type="email"
                  autoComplete="email"
                  placeholder="user@kampus.ac.id"
                  aria-invalid={!!errors.email}
                  aria-describedby={errors.email ? "email-error" : undefined}
                  disabled={isSubmitting || isRateLimited}
                  {...register("email")}
                  className={cn(
                    "h-11 pl-10 rounded-lg transition-colors focus-visible:ring-2",
                    errors.email && "border-destructive focus-visible:ring-destructive"
                  )}
                />
                <Mail className="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground" aria-hidden="true" />
              </div>
              {errors.email && (
                <p id="email-error" className="text-xs text-destructive" role="alert">
                  {errors.email.message}
                </p>
              )}
            </div>

            <Button
              type="submit"
              size="lg"
              className="w-full h-11 text-sm font-semibold rounded-lg shadow-sm"
              disabled={isSubmitting || isRateLimited}
            >
              {isSubmitting && (
                <Loader2 className="mr-2 h-4 w-4 animate-spin" aria-hidden="true" />
              )}
              {isSubmitting ? "Mengirim Tautan..." : "Kirim Tautan Reset"}
            </Button>
          </form>
        ) : (
          <div className="text-center py-2">
            <Link
              href="/login"
              className="inline-flex items-center gap-2 text-sm font-medium text-primary hover:underline"
            >
              <ArrowLeft className="h-4 w-4" />
              Kembali ke Halaman Masuk
            </Link>
          </div>
        )}

        {/* Back to Login link */}
        {!successMessage && (
          <div className="mt-6 border-t border-border/50 pt-4 text-center">
            <Link
              href="/login"
              className="inline-flex items-center gap-1.5 text-xs font-medium text-muted-foreground hover:text-foreground transition-colors"
            >
              <ArrowLeft className="h-3.5 w-3.5" />
              Sudah ingat kata sandi? Masuk sekarang
            </Link>
          </div>
        )}
      </div>
    </div>
  );
}
