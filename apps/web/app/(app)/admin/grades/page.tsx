"use client";

import React, { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Award, Edit3 } from "lucide-react";
import { getAdminGrades, overrideAdminGrade, type AdminGradeItem } from "@/lib/api/admin";
import { getApiErrorMessage } from "@/lib/api/client";
import { PageHeader } from "@/components/common/PageHeader";
import { StatusBadge } from "@/components/common/StatusBadge";
import { EmptyState } from "@/components/common/EmptyState";
import { ErrorState } from "@/components/common/ErrorState";
import { CardSkeleton } from "@/components/common/LoadingSkeleton";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { toast } from "@/hooks/useToast";

export default function AdminGradesPage() {
  const queryClient = useQueryClient();
  const [search, setSearch] = useState("");
  const [editing, setEditing] = useState<AdminGradeItem | null>(null);
  const [numericValue, setNumericValue] = useState("");
  const [reason, setReason] = useState("");

  const gradesQuery = useQuery({
    queryKey: ["admin-grades", search],
    queryFn: () => getAdminGrades({ search: search || undefined, per_page: 50 }),
  });

  const overrideMutation = useMutation({
    mutationFn: () =>
      overrideAdminGrade(editing!.id, {
        numeric_value: Number(numericValue),
        reason,
      }),
    onSuccess: () => {
      toast({ title: "Nilai diperbarui", description: "Perubahan nilai dicatat dalam log audit." });
      setEditing(null);
      setNumericValue("");
      setReason("");
      void queryClient.invalidateQueries({ queryKey: ["admin-grades"] });
    },
    onError: (err) => {
      toast({ title: "Gagal merevisi nilai", description: getApiErrorMessage(err), variant: "destructive" });
    },
  });

  const grades = gradesQuery.data ?? [];

  return (
    <div className="space-y-6">
      <PageHeader
        title="Manajemen & Override Nilai"
        description="Tinjau nilai mahasiswa dan lakukan revisi nilai resmi oleh Super Admin."
      />

      <Input
        placeholder="Cari nama/NIM mahasiswa atau kode/nama mata kuliah..."
        value={search}
        onChange={(e) => setSearch(e.target.value)}
        className="max-w-md"
      />

      {editing && (
        <form
          onSubmit={(e) => {
            e.preventDefault();
            overrideMutation.mutate();
          }}
          className="rounded-xl border bg-card p-5 space-y-3"
        >
          <p className="text-sm font-semibold">
            Revisi Nilai — {editing.student?.full_name} ({editing.course_class?.course?.name})
          </p>
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <Input
              type="number"
              min={0}
              max={100}
              step="0.01"
              placeholder="Nilai angka (0-100)"
              value={numericValue}
              onChange={(e) => setNumericValue(e.target.value)}
              required
            />
            <Input
              placeholder="Alasan revisi nilai..."
              value={reason}
              onChange={(e) => setReason(e.target.value)}
              className="sm:col-span-2"
              required
            />
          </div>
          <div className="flex justify-end gap-2">
            <Button type="button" size="sm" variant="outline" onClick={() => setEditing(null)}>
              Batal
            </Button>
            <Button type="submit" size="sm" disabled={overrideMutation.isPending}>
              {overrideMutation.isPending ? "Menyimpan..." : "Simpan Revisi"}
            </Button>
          </div>
        </form>
      )}

      {gradesQuery.isLoading ? (
        <CardSkeleton />
      ) : gradesQuery.isError ? (
        <ErrorState title="Gagal Memuat Nilai" description="Tidak dapat mengambil daftar nilai." onRetry={() => gradesQuery.refetch()} />
      ) : grades.length === 0 ? (
        <EmptyState icon={Award} title="Belum ada data nilai" description="Belum ada nilai yang tersimpan." />
      ) : (
        <div className="space-y-2.5">
          {grades.map((g) => (
            <div key={g.id} className="flex flex-col gap-3 rounded-xl border bg-card p-4 sm:flex-row sm:items-center sm:justify-between">
              <div className="space-y-1">
                <div className="flex flex-wrap items-center gap-2">
                  <span className="font-semibold text-sm">
                    {g.student?.full_name} ({g.student?.nim})
                  </span>
                  <StatusBadge status={g.status === "published" ? "active" : "draft"} label={g.status} />
                </div>
                <p className="text-xs text-muted-foreground">
                  {g.course_class?.course?.code} — {g.course_class?.course?.name} (Kelas {g.course_class?.class_code}) • {g.course_class?.academic_period?.name}
                </p>
              </div>
              <div className="flex items-center gap-3">
                <div className="text-right">
                  <span className="text-sm font-bold">{g.letter_value ?? "-"}</span>
                  <span className="ml-1.5 text-xs text-muted-foreground">({g.numeric_value ?? "-"})</span>
                </div>
                <Button
                  size="sm"
                  variant="outline"
                  className="text-xs gap-1"
                  onClick={() => {
                    setEditing(g);
                    setNumericValue(g.numeric_value !== null ? String(g.numeric_value) : "");
                    setReason("");
                  }}
                >
                  <Edit3 className="size-3.5" />
                  Override
                </Button>
              </div>
            </div>
          ))}
        </div>
      )}
    </div>
  );
}
