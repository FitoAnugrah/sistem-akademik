"use client";

import React, { useState } from "react";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { Trash2, Upload } from "lucide-react";
import { deleteAdminDocument, getAdminDocuments, uploadAdminDocument } from "@/lib/api/admin";
import { getApiErrorMessage } from "@/lib/api/client";
import { useHasRole } from "@/lib/auth/session";
import { PageHeader } from "@/components/common/PageHeader";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { Label } from "@/components/ui/label";
import { toast } from "@/hooks/useToast";

type AdminUploadCategory =
  | "khs"
  | "transcript"
  | "payment_proof"
  | "letter"
  | "other";

const ADMIN_CATEGORIES: { value: AdminUploadCategory; label: string }[] = [
  { value: "payment_proof", label: "Bukti Pembayaran (payment_proof)" },
  { value: "khs", label: "Kartu Hasil Studi (khs)" },
  { value: "transcript", label: "Transkrip Akademik (transcript)" },
  { value: "letter", label: "Surat Keterangan (letter)" },
  { value: "other", label: "Dokumen Lainnya (other)" },
];

const FINANCE_CATEGORIES: { value: AdminUploadCategory; label: string }[] = [
  { value: "payment_proof", label: "Bukti Pembayaran (payment_proof)" },
];

export default function AdminDocumentsUploadPage() {
  const queryClient = useQueryClient();
  const isAdmin = useHasRole("superadmin");
  const categories = isAdmin ? ADMIN_CATEGORIES : FINANCE_CATEGORIES;

  const docsQuery = useQuery({
    queryKey: ["admin-documents"],
    queryFn: () => getAdminDocuments({ per_page: 50 }),
  });

  const deleteMutation = useMutation({
    mutationFn: deleteAdminDocument,
    onSuccess: () => {
      toast({ title: "Dokumen dihapus" });
      void queryClient.invalidateQueries({ queryKey: ["admin-documents"] });
    },
    onError: (err) => {
      toast({ title: "Gagal menghapus dokumen", description: getApiErrorMessage(err), variant: "destructive" });
    },
  });

  const [studentId, setStudentId] = useState("");
  const [category, setCategory] = useState<AdminUploadCategory>("payment_proof");
  const [title, setTitle] = useState("");
  const [description, setDescription] = useState("");
  const [file, setFile] = useState<File | null>(null);
  const [isSubmitting, setIsSubmitting] = useState(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!file) {
      toast({
        title: "File wajib dipilih",
        description: "Pilih file PDF, JPG, atau PNG maksimal 20MB.",
        variant: "destructive",
      });
      return;
    }

    const formData = new FormData();
    formData.append("student_id", studentId.trim());
    formData.append("category", isAdmin ? category : "payment_proof");
    formData.append("title", title.trim());
    if (description.trim()) {
      formData.append("description", description.trim());
    }
    formData.append("file", file);

    try {
      setIsSubmitting(true);
      await uploadAdminDocument(formData);
      toast({
        title: "Dokumen berhasil diunggah",
        description: "Dokumen telah tersimpan dan tersedia bagi mahasiswa.",
      });
      setTitle("");
      setDescription("");
      setFile(null);
      void queryClient.invalidateQueries({ queryKey: ["admin-documents"] });
    } catch (err) {
      toast({
        title: "Gagal mengunggah dokumen",
        description: getApiErrorMessage(err),
        variant: "destructive",
      });
    } finally {
      setIsSubmitting(false);
    }
  };

  return (
    <div className="max-w-2xl space-y-6">
      <PageHeader
        title="Upload Dokumen Mahasiswa"
        description={
          isAdmin
            ? "Unggah dokumen resmi mahasiswa (KHS, transkrip, surat keterangan, atau bukti pembayaran)."
            : "Unggah dokumen bukti pembayaran (payment_proof) untuk mahasiswa."
        }
      />

      <form onSubmit={handleSubmit} className="rounded-xl border bg-card p-6 space-y-4">
        <div className="space-y-1.5">
          <Label htmlFor="student_id">ID Mahasiswa (UUID)</Label>
          <Input
            id="student_id"
            value={studentId}
            onChange={(e) => setStudentId(e.target.value)}
            placeholder="Contoh: 0195..."
            required
          />
        </div>

        <div className="space-y-1.5">
          <Label htmlFor="category">Kategori Dokumen</Label>
          <select
            id="category"
            value={isAdmin ? category : "payment_proof"}
            onChange={(e) => setCategory(e.target.value as AdminUploadCategory)}
            disabled={!isAdmin}
            className="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
          >
            {categories.map((cat) => (
              <option key={cat.value} value={cat.value}>
                {cat.label}
              </option>
            ))}
          </select>
        </div>

        <div className="space-y-1.5">
          <Label htmlFor="title">Judul Dokumen</Label>
          <Input
            id="title"
            value={title}
            onChange={(e) => setTitle(e.target.value)}
            placeholder="Contoh: Bukti Pembayaran UKT Semester Genap"
            required
          />
        </div>

        <div className="space-y-1.5">
          <Label htmlFor="description">Keterangan (Opsional)</Label>
          <Input
            id="description"
            value={description}
            onChange={(e) => setDescription(e.target.value)}
            placeholder="Catatan tambahan..."
          />
        </div>

        <div className="space-y-1.5">
          <Label htmlFor="file">File Dokumen (PDF, JPG, PNG, maks. 20MB)</Label>
          <Input
            id="file"
            type="file"
            accept=".pdf,.jpg,.jpeg,.png"
            onChange={(e) => setFile(e.target.files?.[0] ?? null)}
            required
          />
        </div>

        <Button type="submit" disabled={isSubmitting} className="gap-2">
          <Upload className="size-4" />
          {isSubmitting ? "Mengunggah..." : "Upload Dokumen"}
        </Button>
      </form>

      <div className="space-y-3">
        <h2 className="text-sm font-semibold">Daftar Dokumen Tersimpan</h2>
        {(docsQuery.data ?? []).length === 0 ? (
          <p className="text-xs text-muted-foreground">Belum ada dokumen tersimpan.</p>
        ) : (
          <div className="space-y-2">
            {(docsQuery.data ?? []).map((doc) => (
              <div key={doc.id} className="flex items-center justify-between rounded-xl border bg-card px-4 py-3 text-sm">
                <div>
                  <p className="font-semibold">{doc.title}</p>
                  <p className="text-xs text-muted-foreground">
                    Kategori: {doc.category_label ?? doc.category} • {doc.file_size_label}
                  </p>
                </div>
                {isAdmin && (
                  <Button
                    size="sm"
                    variant="destructive"
                    className="text-xs gap-1"
                    onClick={() => deleteMutation.mutate(doc.id)}
                  >
                    <Trash2 className="size-3.5" />
                    Hapus
                  </Button>
                )}
              </div>
            ))}
          </div>
        )}
      </div>
    </div>
  );
}
