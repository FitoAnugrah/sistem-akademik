"use client";

import React, { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Database, Plus, Trash2 } from "lucide-react";
import {
  createMasterRecord,
  deleteMasterRecord,
  getMasterList,
  type MasterResourceKey,
} from "@/lib/api/admin";
import { getApiErrorMessage } from "@/lib/api/client";
import { PageHeader } from "@/components/common/PageHeader";
import { EmptyState } from "@/components/common/EmptyState";
import { CardSkeleton } from "@/components/common/LoadingSkeleton";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { toast } from "@/hooks/useToast";

const TABS: { key: MasterResourceKey; label: string }[] = [
  { key: "faculties", label: "Fakultas" },
  { key: "programs", label: "Program Studi" },
  { key: "academic-periods", label: "Periode Akademik" },
  { key: "courses", label: "Mata Kuliah" },
  { key: "rooms", label: "Ruangan" },
  { key: "course-classes", label: "Kelas" },
  { key: "schedules", label: "Jadwal" },
];

export default function AdminMasterPage() {
  const queryClient = useQueryClient();
  const [activeTab, setActiveTab] = useState<MasterResourceKey>("faculties");
  const [formState, setFormState] = useState<Record<string, string>>({});

  const listQuery = useQuery({
    queryKey: ["admin-master", activeTab],
    queryFn: () => getMasterList<Record<string, unknown>>(activeTab),
  });

  // Lookup lists for foreign keys
  const facultiesQuery = useQuery({
    queryKey: ["master-fk-faculties"],
    queryFn: () => getMasterList<{ id: string; code: string; name: string }>("faculties"),
    enabled: activeTab === "programs",
  });
  const coursesQuery = useQuery({
    queryKey: ["master-fk-courses"],
    queryFn: () => getMasterList<{ id: string; code: string; name: string }>("courses"),
    enabled: activeTab === "course-classes",
  });
  const periodsQuery = useQuery({
    queryKey: ["master-fk-periods"],
    queryFn: () => getMasterList<{ id: string; code: string; name: string }>("academic-periods"),
    enabled: activeTab === "course-classes",
  });
  const lecturersQuery = useQuery({
    queryKey: ["master-fk-lecturers"],
    queryFn: async () => {
      const res = await getMasterList<{ id: string; lecturer_number: string; full_name: string }>(
        "lecturers" as MasterResourceKey
      );
      return res;
    },
    enabled: activeTab === "course-classes",
  });
  const classesQuery = useQuery({
    queryKey: ["master-fk-classes"],
    queryFn: () =>
      getMasterList<{ id: string; class_code: string; course?: { code: string; name: string } }>(
        "course-classes"
      ),
    enabled: activeTab === "schedules",
  });
  const roomsQuery = useQuery({
    queryKey: ["master-fk-rooms"],
    queryFn: () => getMasterList<{ id: string; code: string; name: string }>("rooms"),
    enabled: activeTab === "schedules",
  });

  const createMutation = useMutation({
    mutationFn: () => {
      const payload: Record<string, unknown> = { ...formState };
      if (activeTab === "programs") payload.max_credits_per_term = Number(formState.max_credits_per_term || 24);
      if (activeTab === "academic-periods") payload.year = Number(formState.year || new Date().getFullYear());
      if (activeTab === "courses") payload.credits = Number(formState.credits || 3);
      if (activeTab === "rooms" || activeTab === "course-classes") payload.capacity = Number(formState.capacity || 40);
      if (activeTab === "schedules") payload.day_of_week = Number(formState.day_of_week || 1);
      return createMasterRecord(activeTab, payload);
    },
    onSuccess: () => {
      toast({ title: "Data berhasil ditambahkan" });
      setFormState({});
      void queryClient.invalidateQueries({ queryKey: ["admin-master", activeTab] });
    },
    onError: (err) => {
      toast({ title: "Gagal menyimpan data", description: getApiErrorMessage(err), variant: "destructive" });
    },
  });

  const deleteMutation = useMutation({
    mutationFn: (id: string) => deleteMasterRecord(activeTab, id),
    onSuccess: () => {
      toast({ title: "Data berhasil dihapus" });
      void queryClient.invalidateQueries({ queryKey: ["admin-master", activeTab] });
    },
    onError: (err) => {
      toast({ title: "Gagal menghapus data", description: getApiErrorMessage(err), variant: "destructive" });
    },
  });

  const setField = (k: string, v: string) => setFormState((prev) => ({ ...prev, [k]: v }));
  const items = listQuery.data ?? [];

  return (
    <div className="space-y-6">
      <PageHeader
        title="Master Data Akademik"
        description="Kelola fakultas, program studi, periode akademik, mata kuliah, ruangan, kelas, dan jadwal."
      />

      <div className="flex flex-wrap gap-2">
        {TABS.map((t) => (
          <Button
            key={t.key}
            size="sm"
            variant={activeTab === t.key ? "default" : "outline"}
            onClick={() => {
              setActiveTab(t.key);
              setFormState({});
            }}
          >
            {t.label}
          </Button>
        ))}
      </div>

      {/* Create Form */}
      <form
        onSubmit={(e) => {
          e.preventDefault();
          createMutation.mutate();
        }}
        className="rounded-xl border bg-card p-5 space-y-4"
      >
        <div className="flex items-center gap-2 text-sm font-semibold">
          <Plus className="size-4" />
          <span>Tambah {TABS.find((t) => t.key === activeTab)?.label}</span>
        </div>

        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
          {activeTab === "faculties" && (
            <>
              <div className="space-y-1"><Label>Kode</Label><Input value={formState.code ?? ""} onChange={(e) => setField("code", e.target.value)} required /></div>
              <div className="space-y-1 sm:col-span-2"><Label>Nama Fakultas</Label><Input value={formState.name ?? ""} onChange={(e) => setField("name", e.target.value)} required /></div>
            </>
          )}

          {activeTab === "programs" && (
            <>
              <div className="space-y-1">
                <Label>Fakultas</Label>
                <select className="flex h-9 w-full rounded-md border border-input bg-background px-3 text-sm" value={formState.faculty_id ?? ""} onChange={(e) => setField("faculty_id", e.target.value)} required>
                  <option value="">Pilih Fakultas...</option>
                  {(facultiesQuery.data ?? []).map((f) => <option key={f.id} value={f.id}>{f.code} — {f.name}</option>)}
                </select>
              </div>
              <div className="space-y-1"><Label>Kode Prodi</Label><Input value={formState.code ?? ""} onChange={(e) => setField("code", e.target.value)} required /></div>
              <div className="space-y-1"><Label>Nama Prodi</Label><Input value={formState.name ?? ""} onChange={(e) => setField("name", e.target.value)} required /></div>
              <div className="space-y-1"><Label>Jenjang</Label><Input placeholder="S1 / D3 / S2" value={formState.degree ?? "S1"} onChange={(e) => setField("degree", e.target.value)} required /></div>
            </>
          )}

          {activeTab === "academic-periods" && (
            <>
              <div className="space-y-1"><Label>Kode</Label><Input placeholder="20261" value={formState.code ?? ""} onChange={(e) => setField("code", e.target.value)} required /></div>
              <div className="space-y-1"><Label>Nama Periode</Label><Input placeholder="Ganjil 2026/2027" value={formState.name ?? ""} onChange={(e) => setField("name", e.target.value)} required /></div>
              <div className="space-y-1"><Label>Tahun</Label><Input type="number" value={formState.year ?? "2026"} onChange={(e) => setField("year", e.target.value)} required /></div>
              <div className="space-y-1">
                <Label>Semester</Label>
                <select className="flex h-9 w-full rounded-md border border-input bg-background px-3 text-sm" value={formState.term ?? "ganjil"} onChange={(e) => setField("term", e.target.value)}>
                  <option value="ganjil">Ganjil</option>
                  <option value="genap">Genap</option>
                  <option value="pendek">Pendek</option>
                </select>
              </div>
              <div className="space-y-1"><Label>Tanggal Mulai</Label><Input type="date" value={formState.starts_at ?? ""} onChange={(e) => setField("starts_at", e.target.value)} required /></div>
              <div className="space-y-1"><Label>Tanggal Selesai</Label><Input type="date" value={formState.ends_at ?? ""} onChange={(e) => setField("ends_at", e.target.value)} required /></div>
              <div className="space-y-1">
                <Label>Status</Label>
                <select className="flex h-9 w-full rounded-md border border-input bg-background px-3 text-sm" value={formState.status ?? "draft"} onChange={(e) => setField("status", e.target.value)}>
                  <option value="draft">Draft</option>
                  <option value="active">Aktif</option>
                  <option value="closed">Ditutup</option>
                </select>
              </div>
            </>
          )}

          {activeTab === "courses" && (
            <>
              <div className="space-y-1"><Label>Kode MK</Label><Input value={formState.code ?? ""} onChange={(e) => setField("code", e.target.value)} required /></div>
              <div className="space-y-1 sm:col-span-2"><Label>Nama Mata Kuliah</Label><Input value={formState.name ?? ""} onChange={(e) => setField("name", e.target.value)} required /></div>
              <div className="space-y-1"><Label>SKS</Label><Input type="number" min={1} max={12} value={formState.credits ?? "3"} onChange={(e) => setField("credits", e.target.value)} required /></div>
            </>
          )}

          {activeTab === "rooms" && (
            <>
              <div className="space-y-1"><Label>Kode Ruang</Label><Input value={formState.code ?? ""} onChange={(e) => setField("code", e.target.value)} required /></div>
              <div className="space-y-1"><Label>Nama Ruang</Label><Input value={formState.name ?? ""} onChange={(e) => setField("name", e.target.value)} required /></div>
              <div className="space-y-1"><Label>Kapasitas</Label><Input type="number" min={1} value={formState.capacity ?? "40"} onChange={(e) => setField("capacity", e.target.value)} required /></div>
              <div className="space-y-1"><Label>Gedung</Label><Input value={formState.building ?? ""} onChange={(e) => setField("building", e.target.value)} /></div>
            </>
          )}

          {activeTab === "course-classes" && (
            <>
              <div className="space-y-1">
                <Label>Mata Kuliah</Label>
                <select className="flex h-9 w-full rounded-md border border-input bg-background px-3 text-sm" value={formState.course_id ?? ""} onChange={(e) => setField("course_id", e.target.value)} required>
                  <option value="">Pilih MK...</option>
                  {(coursesQuery.data ?? []).map((c) => <option key={c.id} value={c.id}>{c.code} — {c.name}</option>)}
                </select>
              </div>
              <div className="space-y-1">
                <Label>Periode</Label>
                <select className="flex h-9 w-full rounded-md border border-input bg-background px-3 text-sm" value={formState.academic_period_id ?? ""} onChange={(e) => setField("academic_period_id", e.target.value)} required>
                  <option value="">Pilih Periode...</option>
                  {(periodsQuery.data ?? []).map((p) => <option key={p.id} value={p.id}>{p.name}</option>)}
                </select>
              </div>
              <div className="space-y-1">
                <Label>Dosen Pengampu</Label>
                <select className="flex h-9 w-full rounded-md border border-input bg-background px-3 text-sm" value={formState.lecturer_id ?? ""} onChange={(e) => setField("lecturer_id", e.target.value)} required>
                  <option value="">Pilih Dosen...</option>
                  {(lecturersQuery.data ?? []).map((l) => <option key={l.id} value={l.id}>{l.full_name}</option>)}
                </select>
              </div>
              <div className="space-y-1"><Label>Kode Kelas</Label><Input placeholder="A" value={formState.class_code ?? "A"} onChange={(e) => setField("class_code", e.target.value)} required /></div>
              <div className="space-y-1"><Label>Kapasitas</Label><Input type="number" min={1} value={formState.capacity ?? "40"} onChange={(e) => setField("capacity", e.target.value)} required /></div>
            </>
          )}

          {activeTab === "schedules" && (
            <>
              <div className="space-y-1">
                <Label>Kelas</Label>
                <select className="flex h-9 w-full rounded-md border border-input bg-background px-3 text-sm" value={formState.course_class_id ?? ""} onChange={(e) => setField("course_class_id", e.target.value)} required>
                  <option value="">Pilih Kelas...</option>
                  {(classesQuery.data ?? []).map((c) => <option key={c.id} value={c.id}>{c.course?.code} ({c.class_code}) — {c.course?.name}</option>)}
                </select>
              </div>
              <div className="space-y-1">
                <Label>Ruangan</Label>
                <select className="flex h-9 w-full rounded-md border border-input bg-background px-3 text-sm" value={formState.room_id ?? ""} onChange={(e) => setField("room_id", e.target.value)} required>
                  <option value="">Pilih Ruang...</option>
                  {(roomsQuery.data ?? []).map((r) => <option key={r.id} value={r.id}>{r.code} — {r.name}</option>)}
                </select>
              </div>
              <div className="space-y-1">
                <Label>Hari</Label>
                <select className="flex h-9 w-full rounded-md border border-input bg-background px-3 text-sm" value={formState.day_of_week ?? "1"} onChange={(e) => setField("day_of_week", e.target.value)}>
                  <option value="1">Senin</option><option value="2">Selasa</option><option value="3">Rabu</option>
                  <option value="4">Kamis</option><option value="5">Jumat</option><option value="6">Sabtu</option>
                </select>
              </div>
              <div className="space-y-1"><Label>Jam Mulai</Label><Input type="time" value={formState.starts_at ?? "08:00"} onChange={(e) => setField("starts_at", e.target.value)} required /></div>
              <div className="space-y-1"><Label>Jam Selesai</Label><Input type="time" value={formState.ends_at ?? "10:00"} onChange={(e) => setField("ends_at", e.target.value)} required /></div>
            </>
          )}
        </div>

        <div className="flex justify-end">
          <Button type="submit" size="sm" disabled={createMutation.isPending}>
            {createMutation.isPending ? "Menyimpan..." : "Tambah Data"}
          </Button>
        </div>
      </form>

      {/* Data List */}
      {listQuery.isLoading ? (
        <CardSkeleton />
      ) : items.length === 0 ? (
        <EmptyState icon={Database} title="Belum ada data" description="Tambahkan data baru melalui formulir di atas." />
      ) : (
        <div className="space-y-2">
          {items.map((item) => {
            const id = String(item.id ?? "");
            const title =
              String(item.name ?? item.class_code ?? item.day_of_week ?? id);
            const subtitle =
              [item.code, item.degree, item.credits ? `${item.credits} SKS` : null, item.status, item.starts_at]
                .filter(Boolean)
                .join(" • ");

            return (
              <div key={id} className="flex items-center justify-between rounded-xl border bg-card px-4 py-3 text-sm">
                <div>
                  <p className="font-semibold">{title}</p>
                  {subtitle && <p className="text-xs text-muted-foreground">{subtitle}</p>}
                </div>
                <Button
                  size="sm"
                  variant="destructive"
                  className="text-xs gap-1"
                  onClick={() => deleteMutation.mutate(id)}
                >
                  <Trash2 className="size-3.5" />
                  Hapus
                </Button>
              </div>
            );
          })}
        </div>
      )}
    </div>
  );
}
