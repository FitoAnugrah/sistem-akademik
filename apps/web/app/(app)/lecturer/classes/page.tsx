"use client";

import React, { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { BarChart2, CheckCircle2, Save } from "lucide-react";
import {
  getClassGrades,
  getLecturerClasses,
  publishClassGrades,
  saveClassGrades,
} from "@/lib/api/admin";
import { getApiErrorMessage } from "@/lib/api/client";
import { PageHeader } from "@/components/common/PageHeader";
import { StatusBadge } from "@/components/common/StatusBadge";
import { EmptyState } from "@/components/common/EmptyState";
import { ErrorState } from "@/components/common/ErrorState";
import { CardSkeleton } from "@/components/common/LoadingSkeleton";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { toast } from "@/hooks/useToast";

export default function LecturerClassesPage() {
  const queryClient = useQueryClient();
  const [selectedClassId, setSelectedClassId] = useState<string | null>(null);
  const [scoreDrafts, setScoreDrafts] = useState<Record<string, string>>({});

  const classesQuery = useQuery({
    queryKey: ["lecturer-classes"],
    queryFn: () => getLecturerClasses(),
  });

  const gradesQuery = useQuery({
    queryKey: ["lecturer-class-grades", selectedClassId],
    queryFn: () => getClassGrades(selectedClassId!),
    enabled: Boolean(selectedClassId),
  });

  const saveMutation = useMutation({
    mutationFn: () => {
      const rows = gradesQuery.data?.students ?? [];
      const payload = rows
        .map((row) => {
          const raw = scoreDrafts[row.student_id] ?? (row.numeric_value !== null ? String(row.numeric_value) : "");
          const parsed = Number(raw);
          if (raw === "" || Number.isNaN(parsed)) return null;
          return { student_id: row.student_id, numeric_value: parsed };
        })
        .filter((x): x is { student_id: string; numeric_value: number } => x !== null);
      return saveClassGrades(selectedClassId!, payload);
    },
    onSuccess: () => {
      toast({ title: "Draft nilai disimpan", description: "Nilai mahasiswa berhasil diperbarui." });
      void queryClient.invalidateQueries({ queryKey: ["lecturer-class-grades", selectedClassId] });
      void queryClient.invalidateQueries({ queryKey: ["lecturer-classes"] });
    },
    onError: (err) => {
      toast({
        title: "Gagal menyimpan nilai",
        description: getApiErrorMessage(err),
        variant: "destructive",
      });
    },
  });

  const publishMutation = useMutation({
    mutationFn: () => publishClassGrades(selectedClassId!),
    onSuccess: () => {
      toast({ title: "Nilai dipublikasikan", description: "Nilai resmi kini dapat dilihat mahasiswa." });
      void queryClient.invalidateQueries({ queryKey: ["lecturer-class-grades", selectedClassId] });
      void queryClient.invalidateQueries({ queryKey: ["lecturer-classes"] });
    },
    onError: (err) => {
      toast({
        title: "Gagal memublikasikan nilai",
        description: getApiErrorMessage(err),
        variant: "destructive",
      });
    },
  });

  const classes = classesQuery.data ?? [];

  return (
    <div className="space-y-6">
      <PageHeader
        title="Kelas Perkuliahan & Input Nilai"
        description="Pilih kelas perkuliahan untuk mengisi draft nilai atau memublikasikan nilai resmi."
      />

      {classesQuery.isLoading ? (
        <CardSkeleton />
      ) : classesQuery.isError ? (
        <ErrorState
          title="Gagal Memuat Daftar Kelas"
          description="Tidak dapat memuat data dari /api/v1/lecturer/classes."
          onRetry={() => classesQuery.refetch()}
        />
      ) : classes.length === 0 ? (
        <EmptyState
          icon={BarChart2}
          title="Belum Ada Kelas"
          description="Tidak ada kelas perkuliahan yang tersedia."
        />
      ) : (
        <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
          <div className="space-y-2">
            {classes.map((cls) => (
              <button
                key={cls.id}
                type="button"
                onClick={() => {
                  setSelectedClassId(cls.id);
                  setScoreDrafts({});
                }}
                className={`w-full rounded-xl border p-4 text-left transition-colors ${
                  selectedClassId === cls.id
                    ? "border-primary bg-primary/5"
                    : "bg-card hover:bg-muted/40"
                }`}
              >
                <p className="text-sm font-semibold">
                  {cls.course?.code} — {cls.course?.name}
                </p>
                <p className="text-xs text-muted-foreground mt-1">
                  Kelas {cls.class_code} • {cls.enrolled_count} mahasiswa • {cls.published_count} dipublikasikan
                </p>
              </button>
            ))}
          </div>

          <div className="lg:col-span-2">
            {!selectedClassId ? (
              <div className="rounded-xl border bg-card p-8 text-center text-sm text-muted-foreground">
                Pilih salah satu kelas di sebelah kiri untuk mengelola nilai mahasiswa.
              </div>
            ) : gradesQuery.isLoading ? (
              <CardSkeleton />
            ) : gradesQuery.isError ? (
              <ErrorState
                title="Gagal Memuat Nilai Kelas"
                description="Tidak dapat memuat daftar mahasiswa pada kelas ini."
                onRetry={() => gradesQuery.refetch()}
              />
            ) : (
              <div className="rounded-xl border bg-card p-5 space-y-4">
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <h2 className="text-base font-semibold">Daftar Nilai Mahasiswa</h2>
                  <div className="flex gap-2">
                    <Button
                      size="sm"
                      variant="outline"
                      disabled={saveMutation.isPending}
                      onClick={() => saveMutation.mutate()}
                      className="gap-1.5 text-xs"
                    >
                      <Save className="size-3.5" />
                      Simpan Draft
                    </Button>
                    <Button
                      size="sm"
                      disabled={publishMutation.isPending}
                      onClick={() => publishMutation.mutate()}
                      className="gap-1.5 text-xs"
                    >
                      <CheckCircle2 className="size-3.5" />
                      Publikasikan
                    </Button>
                  </div>
                </div>

                {(gradesQuery.data?.students ?? []).length === 0 ? (
                  <p className="text-sm text-muted-foreground">Belum ada mahasiswa dengan KRS disetujui pada kelas ini.</p>
                ) : (
                  <div className="divide-y">
                    {(gradesQuery.data?.students ?? []).map((row) => {
                      const val =
                        scoreDrafts[row.student_id] ??
                        (row.numeric_value !== null ? String(row.numeric_value) : "");
                      return (
                        <div
                          key={row.student_id}
                          className="flex items-center justify-between gap-4 py-2.5 text-sm"
                        >
                          <div>
                            <p className="font-medium">{row.full_name}</p>
                            <p className="text-xs text-muted-foreground">
                              {row.nim} • Huruf: {row.letter_value ?? "-"}
                            </p>
                          </div>
                          <div className="flex items-center gap-2">
                            <StatusBadge status={row.status} />
                            <Input
                              type="number"
                              min={0}
                              max={100}
                              step="0.01"
                              value={val}
                              onChange={(e) =>
                                setScoreDrafts((prev) => ({
                                  ...prev,
                                  [row.student_id]: e.target.value,
                                }))
                              }
                              className="w-24 text-right text-xs"
                              aria-label={`Nilai ${row.full_name}`}
                            />
                          </div>
                        </div>
                      );
                    })}
                  </div>
                )}
              </div>
            )}
          </div>
        </div>
      )}
    </div>
  );
}
