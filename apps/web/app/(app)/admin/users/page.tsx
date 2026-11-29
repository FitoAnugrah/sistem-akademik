"use client";

import React, { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Plus, Trash2, Users } from "lucide-react";
import {
  createAdminUser,
  deleteAdminUser,
  getAdminUsers,
  getMasterList,
  updateAdminUser,
  type AdminUserItem,
} from "@/lib/api/admin";
import { getApiErrorMessage } from "@/lib/api/client";
import { PageHeader } from "@/components/common/PageHeader";
import { StatusBadge } from "@/components/common/StatusBadge";
import { EmptyState } from "@/components/common/EmptyState";
import { ErrorState } from "@/components/common/ErrorState";
import { CardSkeleton } from "@/components/common/LoadingSkeleton";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { toast } from "@/hooks/useToast";

export default function AdminUsersPage() {
  const queryClient = useQueryClient();
  const [roleFilter, setRoleFilter] = useState("");
  const [search, setSearch] = useState("");
  const [showCreate, setShowCreate] = useState(false);

  // Create form state
  const [name, setName] = useState("");
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("password123");
  const [role, setRole] = useState<"student" | "lecturer" | "finance">("student");
  const [nim, setNim] = useState("");
  const [programId, setProgramId] = useState("");
  const [lecturerNumber, setLecturerNumber] = useState("");

  const usersQuery = useQuery({
    queryKey: ["admin-users", roleFilter, search],
    queryFn: () => getAdminUsers({ role: roleFilter || undefined, search: search || undefined, per_page: 50 }),
  });

  const programsQuery = useQuery({
    queryKey: ["master-programs"],
    queryFn: () => getMasterList<{ id: string; code: string; name: string }>("programs"),
  });

  const createMutation = useMutation({
    mutationFn: () =>
      createAdminUser({
        name,
        email,
        password,
        role,
        ...(role === "student" ? { nim, program_id: programId } : {}),
        ...(role === "lecturer" ? { lecturer_number: lecturerNumber } : {}),
      }),
    onSuccess: () => {
      toast({ title: "Pengguna ditambahkan", description: "Akun baru berhasil dibuat." });
      setShowCreate(false);
      setName("");
      setEmail("");
      setNim("");
      setLecturerNumber("");
      void queryClient.invalidateQueries({ queryKey: ["admin-users"] });
    },
    onError: (err) => {
      toast({ title: "Gagal membuat pengguna", description: getApiErrorMessage(err), variant: "destructive" });
    },
  });

  const toggleStatusMutation = useMutation({
    mutationFn: (user: AdminUserItem) =>
      updateAdminUser(user.id, { status: user.status === "active" ? "inactive" : "active" }),
    onSuccess: () => {
      toast({ title: "Status pengguna diperbarui" });
      void queryClient.invalidateQueries({ queryKey: ["admin-users"] });
    },
    onError: (err) => {
      toast({ title: "Gagal memperbarui status", description: getApiErrorMessage(err), variant: "destructive" });
    },
  });

  const deleteMutation = useMutation({
    mutationFn: deleteAdminUser,
    onSuccess: () => {
      toast({ title: "Pengguna dihapus" });
      void queryClient.invalidateQueries({ queryKey: ["admin-users"] });
    },
    onError: (err) => {
      toast({ title: "Gagal menghapus pengguna", description: getApiErrorMessage(err), variant: "destructive" });
    },
  });

  const users = usersQuery.data?.items ?? [];
  const programs = programsQuery.data ?? [];

  return (
    <div className="space-y-6">
      <PageHeader
        title="Manajemen Pengguna"
        description="Kelola akun mahasiswa, dosen, dan staf keuangan. Hanya terdapat 1 akun Super Admin di sistem."
        actions={
          <Button size="sm" onClick={() => setShowCreate((v) => !v)} className="gap-1.5">
            <Plus className="size-4" />
            <span>{showCreate ? "Tutup Form" : "Tambah Pengguna"}</span>
          </Button>
        }
      />

      {showCreate && (
        <form
          onSubmit={(e) => {
            e.preventDefault();
            createMutation.mutate();
          }}
          className="rounded-xl border bg-card p-5 space-y-4"
        >
          <h2 className="text-sm font-semibold">Buat Akun Pengguna Baru</h2>
          <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div className="space-y-1.5">
              <Label>Role</Label>
              <select
                className="flex h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                value={role}
                onChange={(e) => setRole(e.target.value as "student" | "lecturer" | "finance")}
              >
                <option value="student">Mahasiswa</option>
                <option value="lecturer">Dosen</option>
                <option value="finance">Keuangan</option>
              </select>
            </div>
            <div className="space-y-1.5">
              <Label>Nama Lengkap</Label>
              <Input value={name} onChange={(e) => setName(e.target.value)} required />
            </div>
            <div className="space-y-1.5">
              <Label>Email</Label>
              <Input type="email" value={email} onChange={(e) => setEmail(e.target.value)} required />
            </div>
            <div className="space-y-1.5">
              <Label>Kata Sandi</Label>
              <Input type="password" value={password} onChange={(e) => setPassword(e.target.value)} minLength={8} required />
            </div>
            {role === "student" && (
              <>
                <div className="space-y-1.5">
                  <Label>NIM</Label>
                  <Input value={nim} onChange={(e) => setNim(e.target.value)} required />
                </div>
                <div className="space-y-1.5">
                  <Label>Program Studi</Label>
                  <select
                    className="flex h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                    value={programId}
                    onChange={(e) => setProgramId(e.target.value)}
                    required
                  >
                    <option value="">Pilih Program Studi...</option>
                    {programs.map((p) => (
                      <option key={p.id} value={p.id}>
                        {p.code} — {p.name}
                      </option>
                    ))}
                  </select>
                </div>
              </>
            )}
            {role === "lecturer" && (
              <div className="space-y-1.5">
                <Label>NIDN / Nomor Dosen</Label>
                <Input value={lecturerNumber} onChange={(e) => setLecturerNumber(e.target.value)} required />
              </div>
            )}
          </div>
          <div className="flex justify-end">
            <Button type="submit" size="sm" disabled={createMutation.isPending}>
              {createMutation.isPending ? "Menyimpan..." : "Simpan Pengguna"}
            </Button>
          </div>
        </form>
      )}

      <div className="flex flex-wrap items-center gap-2">
        <Input
          placeholder="Cari nama, email, NIM, atau NIDN..."
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          className="max-w-xs"
        />
        {[
          { key: "", label: "Semua" },
          { key: "student", label: "Mahasiswa" },
          { key: "lecturer", label: "Dosen" },
          { key: "finance", label: "Keuangan" },
          { key: "superadmin", label: "Super Admin" },
        ].map((tab) => (
          <Button
            key={tab.key}
            size="sm"
            variant={roleFilter === tab.key ? "default" : "outline"}
            onClick={() => setRoleFilter(tab.key)}
          >
            {tab.label}
          </Button>
        ))}
      </div>

      {usersQuery.isLoading ? (
        <CardSkeleton />
      ) : usersQuery.isError ? (
        <ErrorState title="Gagal Memuat Pengguna" description="Tidak dapat mengambil daftar pengguna." onRetry={() => usersQuery.refetch()} />
      ) : users.length === 0 ? (
        <EmptyState icon={Users} title="Belum ada pengguna" description="Tidak ada pengguna yang sesuai dengan filter." />
      ) : (
        <div className="space-y-2.5">
          {users.map((u) => {
            const isSuper = u.roles.some((r) => r.slug === "superadmin");
            return (
              <div key={u.id} className="flex flex-col gap-3 rounded-xl border bg-card p-4 sm:flex-row sm:items-center sm:justify-between">
                <div className="space-y-1">
                  <div className="flex flex-wrap items-center gap-2">
                    <span className="font-semibold text-sm">{u.name}</span>
                    <StatusBadge status={u.status} label={u.status === "active" ? "Aktif" : "Nonaktif"} />
                    {u.roles.map((r) => (
                      <span key={r.id} className="rounded bg-muted px-2 py-0.5 text-[11px] font-medium">
                        {r.slug}
                      </span>
                    ))}
                  </div>
                  <p className="text-xs text-muted-foreground">
                    {u.email}
                    {u.student ? ` • NIM: ${u.student.nim} (${u.student.program_name ?? "-"})` : ""}
                    {u.lecturer ? ` • NIDN: ${u.lecturer.lecturer_number}` : ""}
                  </p>
                </div>
                {!isSuper && (
                  <div className="flex items-center gap-2">
                    <Button
                      size="sm"
                      variant="outline"
                      className="text-xs"
                      onClick={() => toggleStatusMutation.mutate(u)}
                    >
                      {u.status === "active" ? "Nonaktifkan" : "Aktifkan"}
                    </Button>
                    <Button
                      size="sm"
                      variant="destructive"
                      className="text-xs gap-1"
                      onClick={() => deleteMutation.mutate(u.id)}
                    >
                      <Trash2 className="size-3.5" />
                      Hapus
                    </Button>
                  </div>
                )}
              </div>
            );
          })}
        </div>
      )}
    </div>
  );
}
