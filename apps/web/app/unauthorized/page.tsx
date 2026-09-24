"use client";

import React from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { ShieldAlert, LogOut, LayoutDashboard } from "lucide-react";
import { useAuth } from "@/lib/auth/session";
import { Button } from "@/components/ui/button";

export default function UnauthorizedPage() {
  const router = useRouter();
  const { user, logout } = useAuth();

  const handleSwitchAccount = async () => {
    await logout();
    router.replace("/login");
  };

  return (
    <div className="flex min-h-[100dvh] w-full flex-col items-center justify-center p-4 sm:p-8 bg-background font-sans antialiased text-center">
      <div className="w-full max-w-md rounded-2xl border border-border/70 bg-card p-8 shadow-sm space-y-6">
        {/* Warning Icon Badge */}
        <div className="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-destructive/10 text-destructive shadow-sm">
          <ShieldAlert className="h-8 w-8" aria-hidden="true" />
        </div>

        {/* Text Header */}
        <div className="space-y-2">
          <span className="inline-block rounded-full bg-destructive/10 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-destructive">
            Kode Status 403
          </span>
          <h1 className="text-2xl font-bold tracking-tight text-foreground">
            Akses Ditolak
          </h1>
          <p className="text-sm text-muted-foreground leading-relaxed">
            Akun Anda tidak memiliki izin atau peran yang sesuai untuk membuka halaman ini.
          </p>
        </div>

        {/* Current User Info */}
        {user && (
          <div className="rounded-xl border border-border/60 bg-muted/40 p-3.5 text-left text-xs space-y-1">
            <div className="text-muted-foreground">Masuk sebagai:</div>
            <div className="font-semibold text-foreground">{user.name} ({user.email})</div>
            <div className="flex flex-wrap gap-1 pt-1">
              {user.roles.map((r) => (
                <span
                  key={r.slug}
                  className="rounded-md bg-background px-2 py-0.5 font-medium text-foreground/80 border border-border/50 text-[10px]"
                >
                  {r.name}
                </span>
              ))}
            </div>
          </div>
        )}

        {/* Actions */}
        <div className="flex flex-col sm:flex-row gap-3 pt-2">
          <Button
            asChild
            variant="default"
            className="flex-1 h-10 text-xs font-semibold gap-2"
          >
            <Link href="/dashboard">
              <LayoutDashboard className="h-4 w-4" />
              Ke Dashboard
            </Link>
          </Button>

          <Button
            type="button"
            variant="outline"
            onClick={handleSwitchAccount}
            className="flex-1 h-10 text-xs font-semibold gap-2 text-muted-foreground hover:text-foreground"
          >
            <LogOut className="h-4 w-4" />
            Ganti Akun
          </Button>
        </div>

        {/* Help text */}
        <p className="text-xs text-muted-foreground border-t border-border/50 pt-4">
          Jika Anda merasa ini adalah kesalahan sistem, silakan hubungi bagian Administrasi Akademik.
        </p>
      </div>
    </div>
  );
}
