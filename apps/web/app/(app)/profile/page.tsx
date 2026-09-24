"use client";

import React, { useState } from "react";
import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import * as z from "zod";
import {
  User,
  GraduationCap,
  Lock,
  CheckCircle2,
  AlertCircle,
  Loader2,
  ShieldCheck,
} from "lucide-react";
import { getStudentProfile, updateStudentProfile } from "@/lib/api/student";
import { getApiErrorMessage } from "@/lib/api/client";
import { PageHeader } from "@/components/common/PageHeader";
import { StatusBadge } from "@/components/common/StatusBadge";
import { ErrorState } from "@/components/common/ErrorState";
import { CardSkeleton } from "@/components/common/LoadingSkeleton";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";

const profileSchema = z.object({
  phone: z
    .string()
    .max(30, "Nomor telepon maksimal 30 karakter")
    .optional()
    .or(z.literal("")),
  address: z
    .string()
    .max(500, "Alamat maksimal 500 karakter")
    .optional()
    .or(z.literal("")),
  gender: z.enum(["L", "P"], {
    errorMap: () => ({ message: "Pilih jenis kelamin yang valid" }),
  }),
  birth_date: z
    .string()
    .optional()
    .or(z.literal("")),
});

type ProfileFormValues = z.infer<typeof profileSchema>;

export default function ProfilePage() {
  const queryClient = useQueryClient();
  const [successMessage, setSuccessMessage] = useState<string | null>(null);
  const [errorMessage, setErrorMessage] = useState<string | null>(null);

  const {
    data: profile,
    isLoading,
    isError,
    refetch,
  } = useQuery({
    queryKey: ["student-profile"],
    queryFn: getStudentProfile,
    staleTime: 60_000,
  });

  const {
    register,
    handleSubmit,
    reset,
    formState: { errors, isDirty },
  } = useForm<ProfileFormValues>({
    resolver: zodResolver(profileSchema),
    values: profile
      ? {
          phone: profile.phone ?? "",
          address: profile.address ?? "",
          gender: (profile.gender as "L" | "P") ?? "L",
          birth_date: profile.birth_date ?? "",
        }
      : undefined,
  });

  const updateMutation = useMutation({
    mutationFn: updateStudentProfile,
    onSuccess: (updatedData) => {
      setSuccessMessage("Perubahan data pribadi berhasil disimpan.");
      setErrorMessage(null);
      queryClient.setQueryData(["student-profile"], updatedData);
      queryClient.invalidateQueries({ queryKey: ["dashboard-summary"] });
      reset({
        phone: updatedData.phone ?? "",
        address: updatedData.address ?? "",
        gender: (updatedData.gender as "L" | "P") ?? "L",
        birth_date: updatedData.birth_date ?? "",
      });
      setTimeout(() => setSuccessMessage(null), 5000);
    },
    onError: (err) => {
      setErrorMessage(getApiErrorMessage(err));
      setSuccessMessage(null);
    },
  });

  const onSubmit = (values: ProfileFormValues) => {
    setSuccessMessage(null);
    setErrorMessage(null);
    updateMutation.mutate({
      phone: values.phone || null,
      address: values.address || null,
      gender: values.gender,
      birth_date: values.birth_date || null,
    });
  };

  if (isLoading) {
    return (
      <div className="space-y-6">
        <div className="h-8 w-48 animate-pulse rounded-md bg-muted" />
        <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
          <CardSkeleton />
          <CardSkeleton />
        </div>
      </div>
    );
  }

  if (isError || !profile) {
    return (
      <ErrorState
        title="Gagal Memuat Profil"
        description="Terjadi kendala saat mengambil data profil mahasiswa."
        onRetry={() => refetch()}
      />
    );
  }

  return (
    <div className="space-y-8">
      <PageHeader
        title="Data Mahasiswa"
        description="Informasi identitas akademik dan data pribadi mahasiswa."
        badge={
          <StatusBadge
            status={profile.academic_status}
            label={profile.academic_status === "active" ? "Aktif" : profile.academic_status}
          />
        }
      />

      {/* Alert Banners */}
      {successMessage && (
        <div className="flex items-center gap-2.5 rounded-xl border border-emerald-500/30 bg-emerald-50/50 p-4 text-sm text-emerald-800 dark:bg-emerald-950/20 dark:text-emerald-300">
          <CheckCircle2 className="size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
          <span>{successMessage}</span>
        </div>
      )}

      {errorMessage && (
        <div className="flex items-center gap-2.5 rounded-xl border border-destructive/30 bg-destructive/10 p-4 text-sm text-destructive">
          <AlertCircle className="size-4 shrink-0" />
          <span>{errorMessage}</span>
        </div>
      )}

      <div className="grid grid-cols-1 gap-8 lg:grid-cols-2">
        {/* Section 1: Read-Only Academic Information */}
        <section
          aria-label="Informasi Akademik"
          className="space-y-4 rounded-xl border bg-card p-5 shadow-xs sm:p-6"
        >
          <div className="flex items-center justify-between border-b pb-3">
            <div className="flex items-center gap-2">
              <GraduationCap className="size-5 text-primary" />
              <h2 className="text-base font-semibold text-foreground">
                Informasi Akademik
              </h2>
            </div>
            <span className="flex items-center gap-1 rounded-md bg-muted px-2 py-0.5 text-[11px] font-medium text-muted-foreground">
              <Lock className="size-3" />
              Terkunci
            </span>
          </div>

          <div className="grid grid-cols-1 gap-4 text-sm sm:grid-cols-2">
            <div>
              <p className="text-xs font-medium text-muted-foreground">
                Nomor Induk Mahasiswa (NIM)
              </p>
              <p className="mt-1 font-semibold text-foreground">{profile.nim}</p>
            </div>

            <div>
              <p className="text-xs font-medium text-muted-foreground">
                Program Studi
              </p>
              <p className="mt-1 font-semibold text-foreground">
                {profile.program?.name} ({profile.program?.degree})
              </p>
            </div>

            <div>
              <p className="text-xs font-medium text-muted-foreground">
                Fakultas
              </p>
              <p className="mt-1 font-medium text-foreground">
                {profile.program?.faculty?.name ?? "—"}
              </p>
            </div>

            <div>
              <p className="text-xs font-medium text-muted-foreground">
                Tahun Angkatan
              </p>
              <p className="mt-1 font-medium text-foreground">{profile.entry_year}</p>
            </div>

            <div>
              <p className="text-xs font-medium text-muted-foreground">
                Semester Berjalan
              </p>
              <p className="mt-1 font-medium text-foreground">
                Semester {profile.current_semester}
              </p>
            </div>

            <div>
              <p className="text-xs font-medium text-muted-foreground">
                Status Akademik
              </p>
              <div className="mt-1">
                <StatusBadge status={profile.academic_status} />
              </div>
            </div>
          </div>

          <div className="rounded-lg bg-muted/40 p-3 text-xs text-muted-foreground">
            <div className="flex items-start gap-2">
              <ShieldCheck className="size-4 shrink-0 text-muted-foreground" />
              <span>
                Data akademik dikelola secara terpusat oleh Biro Administrasi Akademik.
                Untuk pengajuan perubahan data akademik resmi, hubungi bagian kemahasiswaan.
              </span>
            </div>
          </div>
        </section>

        {/* Section 2: Editable Personal & Contact Information */}
        <section
          aria-label="Data Pribadi & Kontak"
          className="space-y-4 rounded-xl border bg-card p-5 shadow-xs sm:p-6"
        >
          <div className="flex items-center gap-2 border-b pb-3">
            <User className="size-5 text-primary" />
            <h2 className="text-base font-semibold text-foreground">
              Data Pribadi & Kontak
            </h2>
          </div>

          <form onSubmit={handleSubmit(onSubmit)} className="space-y-4">
            {/* Full Name (Read-only for safety) */}
            <div className="space-y-1.5">
              <Label className="text-xs text-muted-foreground">Nama Lengkap</Label>
              <Input
                value={profile.full_name}
                disabled
                className="bg-muted/40 text-foreground cursor-not-allowed"
              />
            </div>

            {/* Email (Read-only user account email) */}
            <div className="space-y-1.5">
              <Label className="text-xs text-muted-foreground">Email Akun</Label>
              <Input
                value={profile.email ?? ""}
                disabled
                className="bg-muted/40 text-foreground cursor-not-allowed"
              />
            </div>

            {/* Gender & Birth Date */}
            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <div className="space-y-1.5">
                <Label htmlFor="gender">Jenis Kelamin</Label>
                <select
                  id="gender"
                  {...register("gender")}
                  className="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs transition-colors focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-ring"
                >
                  <option value="L">Laki-laki</option>
                  <option value="P">Perempuan</option>
                </select>
                {errors.gender && (
                  <p className="text-xs text-destructive">{errors.gender.message}</p>
                )}
              </div>

              <div className="space-y-1.5">
                <Label htmlFor="birth_date">Tanggal Lahir</Label>
                <Input
                  id="birth_date"
                  type="date"
                  {...register("birth_date")}
                />
                {errors.birth_date && (
                  <p className="text-xs text-destructive">
                    {errors.birth_date.message}
                  </p>
                )}
              </div>
            </div>

            {/* Phone Number */}
            <div className="space-y-1.5">
              <Label htmlFor="phone">Nomor Telepon / WhatsApp</Label>
              <Input
                id="phone"
                type="tel"
                placeholder="08123456789"
                {...register("phone")}
              />
              {errors.phone && (
                <p className="text-xs text-destructive">{errors.phone.message}</p>
              )}
            </div>

            {/* Address */}
            <div className="space-y-1.5">
              <Label htmlFor="address">Alamat Domisili</Label>
              <textarea
                id="address"
                rows={3}
                placeholder="Alamat lengkap tempat tinggal saat ini"
                {...register("address")}
                className="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs placeholder:text-muted-foreground focus-visible:outline-hidden focus-visible:ring-1 focus-visible:ring-ring disabled:cursor-not-allowed disabled:opacity-50"
              />
              {errors.address && (
                <p className="text-xs text-destructive">{errors.address.message}</p>
              )}
            </div>

            {/* Submit Button */}
            <div className="flex justify-end pt-2">
              <Button
                type="submit"
                disabled={updateMutation.isPending || !isDirty}
                className="min-w-32 gap-2"
              >
                {updateMutation.isPending ? (
                  <>
                    <Loader2 className="size-4 animate-spin" />
                    <span>Menyimpan...</span>
                  </>
                ) : (
                  <span>Simpan Perubahan</span>
                )}
              </Button>
            </div>
          </form>
        </section>
      </div>
    </div>
  );
}
