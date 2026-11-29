"use client";

import React, { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { BarChart2, CheckCircle2, Edit3, Plus, Save, Trash2 } from "lucide-react";
import {
  createMasterRecord,
  deleteMasterRecord,
  getClassGrades,
  getLecturerClasses,
  getMasterList,
  publishClassGrades,
  saveClassGrades,
  updateMasterRecord,
  type MasterResourceKey,
} from "@/lib/api/admin";
import { getApiErrorMessage } from "@/lib/api/client";
import { useHasRole } from "@/lib/auth/session";
import { PageHeader } from "@/components/common/PageHeader";
import { StatusBadge } from "@/components/common/StatusBadge";
import { EmptyState } from "@/components/common/EmptyState";
import { ErrorState } from "@/components/common/ErrorState";
import { CardSkeleton } from "@/components/common/LoadingSkeleton";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { toast } from "@/hooks/useToast";

export default function LecturerClassesPage() {
  const queryClient = useQueryClient();
  const isSuperAdmin = useHasRole("superadmin");
  const [selectedClassId, setSelectedClassId] = useState<string | null>(null);
  const [scoreDrafts, setScoreDrafts] = useState<Record<string, string>>({});

  // Super Admin Class CRUD state
  const [showCreateClass, setShowCreateClass] = useState(false);
  const [editingClassId, setEditingClassId] = useState<string | null>(null);
  const [courseId, setCourseId] = useState("");
  const [periodId, setPeriodId] = useState("");
  const [lecturerId, setLecturerId] = useState("");
  const [classCode, setClassCode] = useState("A");
  const [capacity, setCapacity] = useState("40");
  const [classStatus, setClassStatus] = useState("open");

  const classesQuery = useQuery({
    queryKey: ["lecturer-classes"],
    queryFn: () => getLecturerClasses(),
  });

  const coursesQuery = useQuery({
    queryKey: ["classes-fk-courses"],
    queryFn: () => getMasterList<{ id: string; code: string; name: string }>("courses"),
    enabled: isSuperAdmin && showCreateClass,
  });

  const periodsQuery = useQuery({
    queryKey: ["classes-fk-periods"],
    queryFn: () => getMasterList<{ id: string; name: string }>("academic-periods"),
    enabled: isSuperAdmin && showCreateClass,
  });

  const lecturersQuery = useQuery({
    queryKey: ["classes-fk-lecturers"],
    queryFn: () =>
      getMasterList<{ id: string; full_name: string }>("lecturers" as MasterResourceKey),
    enabled: isSuperAdmin && showCreateClass,
  });

  const createClassMutation = useMutation({
    mutationFn: () =>
      createMasterRecord("course-classes", {
        course_id: courseId,
        academic_period_id: periodId,
        lecturer_id: lecturerId,
        class_code: classCode,
        capacity: Number(capacity || 40),
      }),
    onSuccess: () => {
      toast({ title: "Kelas ditambahkan", description: "Kelas perkuliahan baru berhasil dibuat." });
      setShowCreateClass(false);
      setClassCode("A");
      setCapacity("40");
      void queryClient.invalidateQueries({ queryKey: ["lecturer-classes"] });
    },
    onError: (err) => {
      toast({ title: "Gagal membuat kelas", description: getApiErrorMessage(err), variant: "destructive" });
    },
  });

  const updateClassMutation = useMutation({
    mutationFn: () =>
      updateMasterRecord("course-classes", editingClassId!, {
        class_code: classCode,
        capacity: Number(capacity || 40),
        status: classStatus,
      }),
    onSuccess: () => {
      toast({ title: "Kelas diperbarui" });
      setEditingClassId(null);
      void queryClient.invalidateQueries({ queryKey: ["lecturer-classes"] });
    },
    onError: (err) => {
      toast({ title: "Gagal memperbarui kelas", description: getApiErrorMessage(err), variant: "destructive" });
    },
  });

  const deleteClassMutation = useMutation({
    mutationFn: (id: string) => deleteMasterRecord("course-classes", id),
    onSuccess: (_data, deletedId) => {
      toast({ title: "Kelas dihapus" });
      if (selectedClassId === deletedId) setSelectedClassId(null);
      void queryClient.invalidateQueries({ queryKey: ["lecturer-classes"] });
    },
    onError: (err) => {
      toast({ title: "Gagal menghapus kelas", description: getApiErrorMessage(err), variant: "destructive" });
    },
  });

  const gradesQuery = useQuery({
    queryKey: ["lecturer-class-grades", selectedClassId],
    queryFn: () => getClassGrades(selectedClassId!),
    enabled: Boolean(selectedClassId),
  });

  const saveMutation = useMutation({
    mutationFn: () => {
      const rows = gradesQuery.data ?? [];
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
        description={
          isSuperAdmin
            ? "Kelola kelas perkuliahan (tambah, ubah, hapus) serta isi dan publikasikan nilai mahasiswa."
            : "Pilih kelas perkuliahan untuk mengisi draft nilai atau memublikasikan nilai resmi."
        }
        actions={
          isSuperAdmin ? (
            <Button
              size="sm"
              onClick={() => {
                setEditingClassId(null);
                setShowCreateClass((v) => !v);
              }}
              className="gap-1.5"
            >
              <Plus className="size-4" />
              <span>{showCreateClass ? "Tutup Form" : "Tambah Kelas"}</span>
            </Button>
          ) : undefined
        }
      />

      {isSuperAdmin && showCreateClass && (
        <form
          onSubmit={(e) => {
            e.preventDefault();
            createClassMutation.mutate();
          }}
          className="rounded-xl border bg-card p-5 space-y-4"
        >
          <h2 className="text-sm font-semibold">Tambah Kelas Perkuliahan Baru</h2>
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div className="space-y-1">
              <Label>Mata Kuliah</Label>
              <select className="flex h-9 w-full rounded-md border border-input bg-background px-3 text-sm" value={courseId} onChange={(e) => setCourseId(e.target.value)} required>
                <option value="">Pilih Mata Kuliah...</option>
                {(coursesQuery.data ?? []).map((c) => <option key={c.id} value={c.id}>{c.code} — {c.name}</option>)}
              </select>
            </div>
            <div className="space-y-1">
              <Label>Periode Akademik</Label>
              <select className="flex h-9 w-full rounded-md border border-input bg-background px-3 text-sm" value={periodId} onChange={(e) => setPeriodId(e.target.value)} required>
                <option value="">Pilih Periode...</option>
                {(periodsQuery.data ?? []).map((p) => <option key={p.id} value={p.id}>{p.name}</option>)}
              </select>
            </div>
            <div className="space-y-1">
              <Label>Dosen Pengampu</Label>
              <select className="flex h-9 w-full rounded-md border border-input bg-background px-3 text-sm" value={lecturerId} onChange={(e) => setLecturerId(e.target.value)} required>
                <option value="">Pilih Dosen...</option>
                {(lecturersQuery.data ?? []).map((l) => <option key={l.id} value={l.id}>{l.full_name}</option>)}
              </select>
            </div>
            <div className="space-y-1">
              <Label>Kode Kelas</Label>
              <Input value={classCode} onChange={(e) => setClassCode(e.target.value)} required />
            </div>
            <div className="space-y-1">
              <Label>Kapasitas</Label>
              <Input type="number" min={1} value={capacity} onChange={(e) => setCapacity(e.target.value)} required />
            </div>
          </div>
          <div className="flex justify-end">
            <Button type="submit" size="sm" disabled={createClassMutation.isPending}>
              {createClassMutation.isPending ? "Menyimpan..." : "Simpan Kelas"}
            </Button>
          </div>
        </form>
      )}

      {isSuperAdmin && editingClassId && (
        <form
          onSubmit={(e) => {
            e.preventDefault();
            updateClassMutation.mutate();
          }}
          className="rounded-xl border bg-card p-5 space-y-4"
        >
          <h2 className="text-sm font-semibold">Edit Kelas Perkuliahan</h2>
          <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
            <div className="space-y-1">
              <Label>Kode Kelas</Label>
              <Input value={classCode} onChange={(e) => setClassCode(e.target.value)} required />
            </div>
            <div className="space-y-1">
              <Label>Kapasitas</Label>
              <Input type="number" min={1} value={capacity} onChange={(e) => setCapacity(e.target.value)} required />
            </div>
            <div className="space-y-1">
              <Label>Status</Label>
              <select className="flex h-9 w-full rounded-md border border-input bg-background px-3 text-sm" value={classStatus} onChange={(e) => setClassStatus(e.target.value)}>
                <option value="open">Buka (open)</option>
                <option value="closed">Tutup (closed)</option>
                <option value="cancelled">Dibatalkan (cancelled)</option>
              </select>
            </div>
          </div>
          <div className="flex justify-end gap-2">
            <Button type="button" size="sm" variant="outline" onClick={() => setEditingClassId(null)}>Batal</Button>
            <Button type="submit" size="sm" disabled={updateClassMutation.isPending}>
              {updateClassMutation.isPending ? "Menyimpan..." : "Simpan Perubahan"}
            </Button>
          </div>
        </form>
      )}

      {classesQuery.isLoading ? (
        <CardSkeleton />
      ) : classesQuery.isError ? (
        <ErrorState
          title="Gagal Memuat Daftar Kelas"
          description="Tidak dapat memuat daftar kelas perkuliahan. Silakan coba lagi."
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
              <div
                key={cls.id}
                className={`w-full rounded-xl border p-4 transition-colors ${
                  selectedClassId === cls.id
                    ? "border-primary bg-primary/5"
                    : "bg-card hover:bg-muted/40"
                }`}
              >
                <button
                  type="button"
                  onClick={() => {
                    setSelectedClassId(cls.id);
                    setScoreDrafts({});
                  }}
                  className="w-full text-left"
                >
                  <p className="text-sm font-semibold">
                    {cls.course?.code} — {cls.course?.name}
                  </p>
                  <p className="text-xs text-muted-foreground mt-1">
                    Kelas {cls.class_code} • {cls.enrolled_count} mahasiswa • {cls.published_count} dipublikasikan
                  </p>
                </button>
                {isSuperAdmin && (
                  <div className="mt-3 flex items-center gap-2 border-t pt-2.5">
                    <Button
                      size="sm"
                      variant="outline"
                      className="h-7 text-xs gap-1"
                      onClick={() => {
                        setShowCreateClass(false);
                        setEditingClassId(cls.id);
                        setClassCode(cls.class_code);
                        setCapacity(String(cls.capacity ?? 40));
                        setClassStatus(cls.status ?? "open");
                      }}
                    >
                      <Edit3 className="size-3" />
                      Edit
                    </Button>
                    <Button
                      size="sm"
                      variant="destructive"
                      className="h-7 text-xs gap-1"
                      onClick={() => deleteClassMutation.mutate(cls.id)}
                    >
                      <Trash2 className="size-3" />
                      Hapus
                    </Button>
                  </div>
                )}
              </div>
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

                {(gradesQuery.data ?? []).length === 0 ? (
                  <p className="text-sm text-muted-foreground">Belum ada mahasiswa dengan KRS disetujui pada kelas ini.</p>
                ) : (
                  <div className="divide-y">
                    {(gradesQuery.data ?? []).map((row) => {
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
