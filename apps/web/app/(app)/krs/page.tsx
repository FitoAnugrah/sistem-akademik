"use client";

import React, { useState, useMemo } from "react";
import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import {
  BookOpen,
  CheckCircle2,
  AlertTriangle,
  Clock,
  Search,
  Plus,
  Trash2,
  Calendar,
  UserCheck,
  RotateCcw,
  Send,
  XCircle,
  Info,
  CalendarDays,
} from "lucide-react";
import {
  getCurrentKrs,
  getAvailableCourses,
  addKrsItem,
  removeKrsItem,
  submitKrs,
  cancelKrs,
  reopenKrs,
} from "@/lib/api/krs";
import { PageHeader } from "@/components/common/PageHeader";
import { Skeleton } from "@/components/common/LoadingSkeleton";
import { ErrorState } from "@/components/common/ErrorState";
import { cn } from "@/lib/utils";
import type { KrsAvailableCourse, KrsCourseClassItem, KrsScheduleItem } from "@/types/krs";

const DAYS = [
  { id: 1, name: "Senin" },
  { id: 2, name: "Selasa" },
  { id: 3, name: "Rabu" },
  { id: 4, name: "Kamis" },
  { id: 5, name: "Jumat" },
  { id: 6, name: "Sabtu" },
];

function getErrorMessage(err: unknown, fallback: string): string {
  if (err && typeof err === "object" && "response" in err) {
    const res = (err as { response?: { data?: { message?: string } } }).response;
    if (res?.data?.message) return res.data.message;
  }
  if (err instanceof Error) return err.message;
  return fallback;
}

export default function KrsWorkspacePage() {
  const queryClient = useQueryClient();

  // Filters & Search state
  const [searchQuery, setSearchQuery] = useState("");
  const [selectedSks, setSelectedSks] = useState<number | null>(null);
  const [selectedDay, setSelectedDay] = useState<number | null>(null);
  const [selectedStatus, setSelectedStatus] = useState<"all" | "open" | "full">("all");

  // Modal states
  const [isSubmitModalOpen, setIsSubmitModalOpen] = useState(false);
  const [isCancelModalOpen, setIsCancelModalOpen] = useState(false);
  const [isReopenModalOpen, setIsReopenModalOpen] = useState(false);
  const [actionError, setActionError] = useState<string | null>(null);

  // Queries
  const {
    data: currentKrs,
    isLoading: isKrsLoading,
    isError: isKrsError,
    error: krsError,
    refetch: refetchKrs,
  } = useQuery({
    queryKey: ["current-krs"],
    queryFn: getCurrentKrs,
  });

  const {
    data: availableCourses = [],
    isLoading: isCoursesLoading,
    isError: isCoursesError,
    error: coursesError,
    refetch: refetchCourses,
  } = useQuery({
    queryKey: ["available-courses"],
    queryFn: getAvailableCourses,
  });

  // Mutations
  const addMutation = useMutation({
    mutationFn: (classId: string) => addKrsItem(classId),
    onSuccess: () => {
      setActionError(null);
      queryClient.invalidateQueries({ queryKey: ["current-krs"] });
      queryClient.invalidateQueries({ queryKey: ["available-courses"] });
    },
    onError: (err: unknown) => {
      setActionError(getErrorMessage(err, "Gagal menambahkan kelas ke KRS."));
    },
  });

  const removeMutation = useMutation({
    mutationFn: (itemId: string) => removeKrsItem(itemId),
    onSuccess: () => {
      setActionError(null);
      queryClient.invalidateQueries({ queryKey: ["current-krs"] });
      queryClient.invalidateQueries({ queryKey: ["available-courses"] });
    },
    onError: (err: unknown) => {
      setActionError(getErrorMessage(err, "Gagal menghapus mata kuliah dari KRS."));
    },
  });

  const submitMutation = useMutation({
    mutationFn: submitKrs,
    onSuccess: () => {
      setIsSubmitModalOpen(false);
      setActionError(null);
      queryClient.invalidateQueries({ queryKey: ["current-krs"] });
      queryClient.invalidateQueries({ queryKey: ["available-courses"] });
    },
    onError: (err: unknown) => {
      setActionError(getErrorMessage(err, "Pengajuan KRS gagal diproses."));
    },
  });

  const cancelMutation = useMutation({
    mutationFn: cancelKrs,
    onSuccess: () => {
      setIsCancelModalOpen(false);
      setActionError(null);
      queryClient.invalidateQueries({ queryKey: ["current-krs"] });
      queryClient.invalidateQueries({ queryKey: ["available-courses"] });
    },
    onError: (err: unknown) => {
      setActionError(getErrorMessage(err, "Gagal membatalkan pengajuan KRS."));
    },
  });

  const reopenMutation = useMutation({
    mutationFn: reopenKrs,
    onSuccess: () => {
      setIsReopenModalOpen(false);
      setActionError(null);
      queryClient.invalidateQueries({ queryKey: ["current-krs"] });
      queryClient.invalidateQueries({ queryKey: ["available-courses"] });
    },
    onError: (err: unknown) => {
      setActionError(getErrorMessage(err, "Gagal membuka kembali draft KRS."));
    },
  });

  // Filtered courses
  const filteredCourses = useMemo(() => {
    return availableCourses.filter((cls) => {
      // Search matching code or name
      if (searchQuery.trim()) {
        const q = searchQuery.toLowerCase();
        const codeMatch = cls.course?.code.toLowerCase().includes(q) ?? false;
        const nameMatch = cls.course?.name.toLowerCase().includes(q) ?? false;
        if (!codeMatch && !nameMatch) return false;
      }

      // SKS filter
      if (selectedSks !== null && cls.course?.credits !== selectedSks) {
        return false;
      }

      // Day filter
      if (selectedDay !== null) {
        const hasDay = cls.schedules.some((s) => s.day_of_week === selectedDay);
        if (!hasDay) return false;
      }

      // Status filter
      if (selectedStatus === "open" && cls.is_full) return false;
      if (selectedStatus === "full" && !cls.is_full) return false;

      return true;
    });
  }, [availableCourses, searchQuery, selectedSks, selectedDay, selectedStatus]);

  // Status indicators
  const krsStatus = currentKrs?.status || "draft";
  const totalCredits = currentKrs?.total_credits || 0;
  const maxCredits = currentKrs?.max_credits || 24;
  const items = currentKrs?.items || [];
  const isDraft = !currentKrs || krsStatus === "draft";
  const isSubmitted = krsStatus === "submitted";
  const isApproved = krsStatus === "approved";
  const isRejected = krsStatus === "rejected";

  const creditPercentage = Math.min(100, Math.round((totalCredits / maxCredits) * 100));

  if (isKrsLoading && isCoursesLoading) {
    return (
      <div className="space-y-6">
        <PageHeader
          title="Kartu Rencana Studi (KRS)"
          description="Rencanakan dan ajukan mata kuliah untuk periode akademik aktif."
        />
        <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
          <Skeleton className="h-32 rounded-2xl" />
          <Skeleton className="h-32 rounded-2xl" />
          <Skeleton className="h-32 rounded-2xl" />
        </div>
      </div>
    );
  }

  if (isKrsError || isCoursesError) {
    const err = krsError || coursesError;
    return (
      <div className="space-y-6">
        <PageHeader
          title="Kartu Rencana Studi (KRS)"
          description="Rencanakan dan ajukan mata kuliah untuk periode akademik aktif."
        />
        <ErrorState
          title="Gagal Memuat Workspace KRS"
          description={getErrorMessage(err, "Terjadi kesalahan saat memuat data rencana studi.")}
          onRetry={() => {
            refetchKrs();
            refetchCourses();
          }}
        />
      </div>
    );
  }

  return (
    <div className="space-y-6 pb-12">
      {/* Page Header */}
      <PageHeader
        title="Kartu Rencana Studi (KRS)"
        description="Pilih kelas perkuliahan, tinjau batas SKS dan jadwal kuliah, kemudian ajukan rencana studi Anda."
      />

      {/* Global Error Alert */}
      {actionError && (
        <div className="flex items-center justify-between rounded-xl bg-rose-50 border border-rose-200 p-4 text-sm text-rose-800 animate-in fade-in slide-in-from-top-2">
          <div className="flex items-center gap-3">
            <AlertTriangle className="h-5 w-5 text-rose-600 flex-shrink-0" />
            <span>{actionError}</span>
          </div>
          <button
            onClick={() => setActionError(null)}
            className="text-rose-600 hover:text-rose-900 font-medium text-xs px-2 py-1 rounded-md"
          >
            Tutup
          </button>
        </div>
      )}

      {/* Top Banner: Academic Period, Status Badge, & SKS Meter */}
      <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div className="flex flex-col md:flex-row md:items-center justify-between gap-6">
          {/* Status & Period Info */}
          <div className="space-y-2">
            <div className="flex items-center gap-3">
              <span className="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">
                <span className="h-2 w-2 rounded-full bg-blue-600 animate-pulse" />
                {currentKrs?.academic_period?.name || "Semester Aktif 2026/2027"}
              </span>

              {isDraft && (
                <span className="inline-flex items-center rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                  Draft Pengisian
                </span>
              )}
              {isSubmitted && (
                <span className="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-700">
                  <Clock className="h-3.5 w-3.5" /> Menunggu Persetujuan
                </span>
              )}
              {isApproved && (
                <span className="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
                  <CheckCircle2 className="h-3.5 w-3.5" /> KRS Disetujui
                </span>
              )}
              {isRejected && (
                <span className="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700">
                  <XCircle className="h-3.5 w-3.5" /> Perlu Revisi
                </span>
              )}
            </div>

            <h2 className="text-xl font-bold text-slate-900">
              {isDraft && "Rencana Studi Mahasiswa (Draft)"}
              {isSubmitted && "Rencana Studi Telah Diajukan"}
              {isApproved && "Rencana Studi Resmi Disetujui"}
              {isRejected && "Rencana Studi Dikembalikan untuk Revisi"}
            </h2>
            <p className="text-sm text-slate-500">
              {isDraft && "Pilih mata kuliah sesuai kuota SKS Anda dan pastikan tidak ada bentrok waktu."}
              {isSubmitted && "Rencana studi Anda telah terkunci dan sedang dalam peninjauan oleh Dosen Pembimbing / Akademik."}
              {isApproved && "KRS Anda telah disahkan secara resmi untuk periode akademik aktif ini."}
              {isRejected && "Dosen / Akademik memberikan catatan revisi pada rencana studi Anda. Silakan buka kembali draft untuk memperbaiki."}
            </p>
          </div>

          {/* SKS Gauge Meter */}
          <div className="min-w-[240px] rounded-xl bg-slate-50 border border-slate-200 p-4">
            <div className="flex items-center justify-between text-xs font-semibold text-slate-600 mb-2">
              <span>Beban SKS Rencana Studi</span>
              <span className="text-slate-900 font-bold">
                {totalCredits} / {maxCredits} SKS
              </span>
            </div>
            <div className="h-3 w-full rounded-full bg-slate-200 overflow-hidden">
              <div
                className={cn(
                  "h-full transition-all duration-300 rounded-full",
                  totalCredits > maxCredits
                    ? "bg-rose-600"
                    : totalCredits === maxCredits
                    ? "bg-emerald-600"
                    : "bg-blue-600"
                )}
                style={{ width: `${creditPercentage}%` }}
              />
            </div>
            <div className="mt-2 flex justify-between text-[11px] text-slate-500">
              <span>{maxCredits - totalCredits} SKS tersisa</span>
              <span>Batas Maks: {maxCredits} SKS</span>
            </div>
          </div>
        </div>

        {/* Rejection Feedback Alert Banner */}
        {isRejected && currentKrs?.rejection_reason && (
          <div className="mt-6 rounded-xl border border-rose-200 bg-rose-50/60 p-4">
            <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
              <div className="flex items-start gap-3">
                <AlertTriangle className="h-5 w-5 text-rose-600 flex-shrink-0 mt-0.5" />
                <div>
                  <h4 className="text-sm font-semibold text-rose-900">Catatan Evaluasi Pembimbing:</h4>
                  <p className="text-sm text-rose-800 mt-1 italic">&ldquo;{currentKrs.rejection_reason}&rdquo;</p>
                </div>
              </div>
              <button
                onClick={() => setIsReopenModalOpen(true)}
                className="inline-flex items-center justify-center gap-2 rounded-lg bg-rose-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-rose-700 transition"
              >
                <RotateCcw className="h-4 w-4" /> Buka Kembali Draft KRS
              </button>
            </div>
          </div>
        )}

        {/* Submitted Alert Banner */}
        {isSubmitted && (
          <div className="mt-6 rounded-xl border border-amber-200 bg-amber-50/60 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div className="flex items-center gap-3">
              <Clock className="h-5 w-5 text-amber-600 flex-shrink-0" />
              <p className="text-sm text-amber-900">
                Kursi perkuliahan Anda telah <strong>dipesan sementara</strong>. Anda dapat membatalkan pengajuan ini selama status masih menunggu persetujuan.
              </p>
            </div>
            <button
              onClick={() => setIsCancelModalOpen(true)}
              className="inline-flex items-center justify-center gap-1.5 rounded-lg border border-amber-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100 transition shadow-sm"
            >
              <RotateCcw className="h-3.5 w-3.5" /> Batalkan Pengajuan
            </button>
          </div>
        )}
      </div>

      {/* Main Workspace Layout (2 Columns) */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {/* Left Column: Course Catalog (7 cols) */}
        <div className="lg:col-span-7 space-y-4">
          <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
            <div className="flex items-center justify-between">
              <div>
                <h3 className="font-bold text-slate-900">Katalog Kelas Perkuliahan</h3>
                <p className="text-xs text-slate-500">Pilih mata kuliah yang ditawarkan pada program studi Anda.</p>
              </div>
              <span className="text-xs font-medium text-slate-500 bg-slate-100 px-2.5 py-1 rounded-full">
                {filteredCourses.length} Kelas Tersedia
              </span>
            </div>

            {/* Filter Bar */}
            <div className="space-y-3 pt-2">
              {/* Search input */}
              <div className="relative">
                <Search className="absolute left-3.5 top-1/2 -translate-y-1/2 h-4 w-4 text-slate-400" />
                <input
                  type="text"
                  placeholder="Cari kode atau nama mata kuliah..."
                  value={searchQuery}
                  onChange={(e) => setSearchQuery(e.target.value)}
                  className="w-full pl-10 pr-4 py-2 text-sm rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition"
                />
              </div>

              {/* SKS & Day Filter Pills */}
              <div className="flex flex-wrap items-center gap-2 pt-1 text-xs">
                <span className="text-slate-400 font-medium mr-1">SKS:</span>
                {[null, 2, 3, 4].map((sks) => (
                  <button
                    key={sks ?? "all"}
                    onClick={() => setSelectedSks(sks)}
                    className={cn(
                      "px-2.5 py-1 rounded-lg font-medium transition",
                      selectedSks === sks
                        ? "bg-blue-600 text-white shadow-sm"
                        : "bg-slate-100 text-slate-600 hover:bg-slate-200"
                    )}
                  >
                    {sks === null ? "Semua" : `${sks} SKS`}
                  </button>
                ))}

                <span className="text-slate-400 font-medium ml-3 mr-1">Hari:</span>
                <button
                  onClick={() => setSelectedDay(null)}
                  className={cn(
                    "px-2.5 py-1 rounded-lg font-medium transition",
                    selectedDay === null
                      ? "bg-blue-600 text-white shadow-sm"
                      : "bg-slate-100 text-slate-600 hover:bg-slate-200"
                  )}
                >
                  Semua
                </button>
                {DAYS.map((d) => (
                  <button
                    key={d.id}
                    onClick={() => setSelectedDay(d.id)}
                    className={cn(
                      "px-2.5 py-1 rounded-lg font-medium transition",
                      selectedDay === d.id
                        ? "bg-blue-600 text-white shadow-sm"
                        : "bg-slate-100 text-slate-600 hover:bg-slate-200"
                    )}
                  >
                    {d.name}
                  </button>
                ))}

                <span className="text-slate-400 font-medium ml-3 mr-1">Status:</span>
                {(["all", "open", "full"] as const).map((status) => (
                  <button
                    key={status}
                    onClick={() => setSelectedStatus(status)}
                    className={cn(
                      "px-2.5 py-1 rounded-lg font-medium transition",
                      selectedStatus === status
                        ? "bg-blue-600 text-white shadow-sm"
                        : "bg-slate-100 text-slate-600 hover:bg-slate-200"
                    )}
                  >
                    {status === "all" ? "Semua" : status === "open" ? "Tersedia" : "Penuh"}
                  </button>
                ))}
              </div>
            </div>

            {/* Courses List */}
            <div className="space-y-3 pt-2">
              {filteredCourses.length === 0 ? (
                <div className="rounded-xl border border-dashed border-slate-200 p-8 text-center text-slate-500">
                  <BookOpen className="h-8 w-8 text-slate-300 mx-auto mb-2" />
                  <p className="text-sm font-semibold text-slate-700">Tidak ada kelas yang sesuai filter</p>
                  <p className="text-xs text-slate-400 mt-1">Coba ubah kata kunci pencarian atau reset filter di atas.</p>
                </div>
              ) : (
                filteredCourses.map((cls) => (
                  <CourseOfferingCard
                    key={cls.id}
                    offering={cls}
                    isDraftEditable={isDraft}
                    isPendingAdd={addMutation.isPending && addMutation.variables === cls.id}
                    onAdd={() => addMutation.mutate(cls.id)}
                  />
                ))
              )}
            </div>
          </div>
        </div>

        {/* Right Column: Selected Study Plan (5 cols) */}
        <div className="lg:col-span-5 space-y-6 sticky top-6">
          <div className="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
            <div className="flex items-center justify-between pb-3 border-b border-slate-100">
              <div>
                <h3 className="font-bold text-slate-900">Rencana Studi Terpilih</h3>
                <p className="text-xs text-slate-500">{items.length} Mata Kuliah Terpilih</p>
              </div>
              <span className="text-sm font-bold text-blue-700 bg-blue-50 px-3 py-1 rounded-full">
                {totalCredits} SKS
              </span>
            </div>

            {/* Selected items list */}
            {items.length === 0 ? (
              <div className="rounded-xl border border-dashed border-slate-200 p-8 text-center text-slate-500">
                <BookOpen className="h-8 w-8 text-slate-300 mx-auto mb-2" />
                <p className="text-sm font-semibold text-slate-700">Belum ada mata kuliah dipilih</p>
                <p className="text-xs text-slate-400 mt-1">
                  Pilih kelas dari katalog di samping untuk mengisi rencana studi Anda.
                </p>
              </div>
            ) : (
              <div className="space-y-3 max-h-[480px] overflow-y-auto pr-1">
                {items.map((item) => (
                  <SelectedCourseItem
                    key={item.id}
                    item={item}
                    isDraftEditable={isDraft}
                    isRemoving={removeMutation.isPending && removeMutation.variables === item.id}
                    onRemove={() => removeMutation.mutate(item.id)}
                  />
                ))}
              </div>
            )}

            {/* Actions Bar */}
            <div className="pt-4 border-t border-slate-100 space-y-3">
              {isDraft && (
                <button
                  disabled={items.length === 0 || submitMutation.isPending}
                  onClick={() => setIsSubmitModalOpen(true)}
                  className="w-full flex items-center justify-center gap-2 rounded-xl bg-blue-600 py-3 text-sm font-semibold text-white shadow-sm hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed transition"
                >
                  <Send className="h-4 w-4" /> Ajukan Rencana Studi (KRS)
                </button>
              )}

              {isSubmitted && (
                <button
                  onClick={() => setIsCancelModalOpen(true)}
                  disabled={cancelMutation.isPending}
                  className="w-full flex items-center justify-center gap-2 rounded-xl border border-amber-300 bg-amber-50 py-3 text-sm font-semibold text-amber-800 hover:bg-amber-100 transition shadow-sm"
                >
                  <RotateCcw className="h-4 w-4" /> Batalkan Pengajuan KRS
                </button>
              )}

              {isRejected && (
                <button
                  onClick={() => setIsReopenModalOpen(true)}
                  disabled={reopenMutation.isPending}
                  className="w-full flex items-center justify-center gap-2 rounded-xl bg-rose-600 py-3 text-sm font-semibold text-white shadow-sm hover:bg-rose-700 transition"
                >
                  <RotateCcw className="h-4 w-4" /> Buka Kembali Draft untuk Revisi
                </button>
              )}

              {isApproved && (
                <div className="rounded-xl bg-emerald-50 border border-emerald-200 p-3.5 text-center text-xs text-emerald-800 font-medium">
                  <CheckCircle2 className="h-4 w-4 text-emerald-600 inline-block mr-1.5 -mt-0.5" />
                  Rencana studi telah resmi disetujui untuk periode akademik aktif ini.
                </div>
              )}
            </div>
          </div>
        </div>
      </div>

      {/* Weekly Schedule Preview Matrix */}
      <div className="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
        <div className="flex items-center justify-between pb-3 border-b border-slate-100">
          <div className="flex items-center gap-2.5">
            <CalendarDays className="h-5 w-5 text-blue-600" />
            <h3 className="font-bold text-slate-900">Preview Jadwal Mingguan Rencana Studi</h3>
          </div>
          <span className="text-xs text-slate-500 font-medium">
            Visualisasi jadwal mata kuliah terpilih
          </span>
        </div>

        <ScheduleTimetablePreview items={items} />
      </div>

      {/* Submit Confirmation Modal */}
      {isSubmitModalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4">
          <div className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl border border-slate-100 space-y-4 animate-in fade-in zoom-in-95">
            <div className="flex items-center gap-3">
              <div className="h-10 w-10 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center flex-shrink-0">
                <Send className="h-5 w-5" />
              </div>
              <div>
                <h4 className="font-bold text-slate-900">Konfirmasi Pengajuan KRS</h4>
                <p className="text-xs text-slate-500">Pastikan seluruh mata kuliah telah sesuai.</p>
              </div>
            </div>

            <div className="rounded-xl bg-slate-50 p-4 text-xs space-y-2 border border-slate-100">
              <div className="flex justify-between text-slate-600">
                <span>Total Mata Kuliah:</span>
                <span className="font-bold text-slate-900">{items.length} Kelas</span>
              </div>
              <div className="flex justify-between text-slate-600">
                <span>Total SKS:</span>
                <span className="font-bold text-blue-600">{totalCredits} SKS</span>
              </div>
              <p className="text-slate-500 pt-2 border-t border-slate-200">
                Setelah diajukan, rencana studi akan dikunci dan kuota kursi pada kelas perkuliahan akan otomatis dipesan.
              </p>
            </div>

            <div className="flex items-center justify-end gap-3 pt-2">
              <button
                type="button"
                onClick={() => setIsSubmitModalOpen(false)}
                className="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 transition"
              >
                Batal
              </button>
              <button
                type="button"
                disabled={submitMutation.isPending}
                onClick={() => submitMutation.mutate()}
                className="px-5 py-2 rounded-xl text-xs font-semibold text-white bg-blue-600 hover:bg-blue-700 shadow-sm transition disabled:opacity-50"
              >
                {submitMutation.isPending ? "Mengajukan..." : "Ya, Ajukan KRS"}
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Cancel Confirmation Modal */}
      {isCancelModalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4">
          <div className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl border border-slate-100 space-y-4 animate-in fade-in zoom-in-95">
            <div className="flex items-center gap-3">
              <div className="h-10 w-10 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center flex-shrink-0">
                <RotateCcw className="h-5 w-5" />
              </div>
              <div>
                <h4 className="font-bold text-slate-900">Batalkan Pengajuan KRS</h4>
                <p className="text-xs text-slate-500">Kembalikan rencana studi ke status draft.</p>
              </div>
            </div>

            <p className="text-xs text-slate-600 bg-amber-50 border border-amber-200 p-3 rounded-xl">
              Membatalkan pengajuan akan melepaskan pesanan kursi Anda pada kelas perkuliahan. Anda dapat memilih mata kuliah kembali setelah dibuka.
            </p>

            <div className="flex items-center justify-end gap-3 pt-2">
              <button
                type="button"
                onClick={() => setIsCancelModalOpen(false)}
                className="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 transition"
              >
                Tutup
              </button>
              <button
                type="button"
                disabled={cancelMutation.isPending}
                onClick={() => cancelMutation.mutate()}
                className="px-5 py-2 rounded-xl text-xs font-semibold text-white bg-amber-600 hover:bg-amber-700 shadow-sm transition disabled:opacity-50"
              >
                {cancelMutation.isPending ? "Memproses..." : "Ya, Batalkan Pengajuan"}
              </button>
            </div>
          </div>
        </div>
      )}

      {/* Reopen Confirmation Modal */}
      {isReopenModalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-sm p-4">
          <div className="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl border border-slate-100 space-y-4 animate-in fade-in zoom-in-95">
            <div className="flex items-center gap-3">
              <div className="h-10 w-10 rounded-full bg-rose-100 text-rose-600 flex items-center justify-center flex-shrink-0">
                <RotateCcw className="h-5 w-5" />
              </div>
              <div>
                <h4 className="font-bold text-slate-900">Buka Kembali Draft KRS</h4>
                <p className="text-xs text-slate-500">Perbaiki mata kuliah sesuai masukan pembimbing.</p>
              </div>
            </div>

            <p className="text-xs text-slate-600 bg-slate-50 border border-slate-200 p-3 rounded-xl">
              KRS akan kembali berstatus Draft sehingga Anda dapat menambah atau menghapus mata kuliah sebelum diajukan kembali.
            </p>

            <div className="flex items-center justify-end gap-3 pt-2">
              <button
                type="button"
                onClick={() => setIsReopenModalOpen(false)}
                className="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-100 transition"
              >
                Batal
              </button>
              <button
                type="button"
                disabled={reopenMutation.isPending}
                onClick={() => reopenMutation.mutate()}
                className="px-5 py-2 rounded-xl text-xs font-semibold text-white bg-rose-600 hover:bg-rose-700 shadow-sm transition disabled:opacity-50"
              >
                {reopenMutation.isPending ? "Membuka..." : "Ya, Buka Kembali Draft"}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}

// ============================================================
// Subcomponents
// ============================================================

function CourseOfferingCard({
  offering,
  isDraftEditable,
  isPendingAdd,
  onAdd,
}: {
  offering: KrsAvailableCourse;
  isDraftEditable: boolean;
  isPendingAdd: boolean;
  onAdd: () => void;
}) {
  const isSelected = offering.is_already_selected;
  const isDuplicate = offering.is_duplicate_course;
  const hasConflict = offering.has_schedule_conflict;
  const isFull = offering.is_full;
  const prereqUnavailable = offering.prerequisite_status === "unavailable";

  // Disabled logic: full capacity is advisory during draft selection; only locks if draft is non-editable, item is selected, duplicate, or has conflict
  const isActionDisabled = !isDraftEditable || isSelected || isDuplicate || hasConflict || isPendingAdd;

  return (
    <div
      className={cn(
        "rounded-xl border p-4 transition-all duration-200",
        isSelected
          ? "border-blue-200 bg-blue-50/40"
          : hasConflict
          ? "border-amber-200 bg-amber-50/20"
          : "border-slate-200 bg-white hover:border-slate-300 hover:shadow-sm"
      )}
    >
      <div className="flex items-start justify-between gap-4">
        <div className="space-y-1.5 flex-1">
          <div className="flex flex-wrap items-center gap-2">
            <span className="font-mono text-xs font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded">
              {offering.course?.code}
            </span>
            <span className="text-xs font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded">
              {offering.course?.credits} SKS
            </span>
            <span className="text-xs font-bold text-slate-700 bg-slate-200/80 px-2 py-0.5 rounded">
              Kelas {offering.class_code}
            </span>

            {/* Diagnostic Badges */}
            {isSelected && (
              <span className="text-[11px] font-semibold text-blue-700 bg-blue-100 px-2 py-0.5 rounded-full inline-flex items-center gap-1">
                <CheckCircle2 className="h-3 w-3" /> Sudah Terpilih
              </span>
            )}
            {isDuplicate && (
              <span className="text-[11px] font-semibold text-amber-700 bg-amber-100 px-2 py-0.5 rounded-full inline-flex items-center gap-1">
                <AlertTriangle className="h-3 w-3" /> Mata Kuliah Serupa Dipilih
              </span>
            )}
            {hasConflict && (
              <span className="text-[11px] font-semibold text-rose-700 bg-rose-100 px-2 py-0.5 rounded-full inline-flex items-center gap-1">
                <AlertTriangle className="h-3 w-3" /> Bentrok Jadwal
              </span>
            )}
            {isFull && !isSelected && (
              <span className="text-[11px] font-semibold text-amber-800 bg-amber-100 px-2 py-0.5 rounded-full inline-flex items-center gap-1">
                <AlertTriangle className="h-3 w-3" /> Kelas Penuh (Kursi Belum Direservasi)
              </span>
            )}
          </div>

          <h4 className="font-bold text-slate-900 text-sm leading-snug">
            {offering.course?.name}
          </h4>

          {/* Lecturer & Schedule Info */}
          <div className="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-500 pt-1">
            <div className="flex items-center gap-1.5">
              <UserCheck className="h-3.5 w-3.5 text-slate-400" />
              <span>{offering.lecturer?.name || "Dosen Belum Ditentukan"}</span>
            </div>
            {offering.schedules.length > 0 && (
              <div className="flex items-center gap-1.5">
                <Calendar className="h-3.5 w-3.5 text-slate-400" />
                <span>
                  {DAYS.find((d) => d.id === offering.schedules[0].day_of_week)?.name},{" "}
                  {offering.schedules[0].start_time?.slice(0, 5)} - {offering.schedules[0].end_time?.slice(0, 5)}
                </span>
                {offering.schedules[0].room && (
                  <span className="text-slate-400">
                    ({offering.schedules[0].room.code})
                  </span>
                )}
              </div>
            )}
          </div>

          {/* Diagnostic Note for Prerequisite Unavailable */}
          {prereqUnavailable && (
            <div className="flex items-center gap-1.5 text-[11px] text-amber-700 bg-amber-50 px-2.5 py-1 rounded-lg mt-1 w-fit">
              <Info className="h-3.5 w-3.5 text-amber-600 flex-shrink-0" />
              <span>Riwayat nilai prasyarat belum tersedia, sehingga kelayakan prasyarat tidak dapat diperiksa otomatis.</span>
            </div>
          )}

          {/* Seat Capacity Counter & Advisory Warning */}
          <div className="flex items-center gap-3 pt-1 text-[11px] text-slate-500">
            <span>
              Kapasitas: {offering.enrolled_count + offering.reserved_count}/{offering.capacity} kursi
            </span>
            <span className={cn("font-medium", offering.remaining_seats > 0 ? "text-emerald-600" : "text-amber-600")}>
              ({offering.remaining_seats} sisa)
            </span>
          </div>

          {isFull && !isSelected && (
            <div className="flex items-center gap-1.5 text-[11px] text-amber-800 bg-amber-50/80 border border-amber-200/60 px-2.5 py-1 rounded-lg mt-1 w-fit">
              <AlertTriangle className="h-3.5 w-3.5 text-amber-600 flex-shrink-0" />
              <span>Kapasitas penuh saat ini. Kelas dapat dimasukkan ke draft, namun kursi baru diverifikasi saat pengajuan resmi (submit).</span>
            </div>
          )}
        </div>

        {/* Action Button */}
        <div className="flex-shrink-0 self-center">
          <button
            onClick={onAdd}
            disabled={isActionDisabled}
            className={cn(
              "flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-semibold transition shadow-sm",
              isSelected
                ? "bg-slate-100 text-slate-400 cursor-not-allowed border border-slate-200"
                : isActionDisabled
                ? "bg-slate-100 text-slate-400 cursor-not-allowed"
                : isFull
                ? "bg-amber-600 text-white hover:bg-amber-700 active:scale-95"
                : "bg-blue-600 text-white hover:bg-blue-700 active:scale-95"
            )}
          >
            {isSelected ? (
              <>
                <CheckCircle2 className="h-3.5 w-3.5" /> Terpilih
              </>
            ) : isPendingAdd ? (
              "Memilih..."
            ) : (
              <>
                <Plus className="h-3.5 w-3.5" /> {isFull ? "Pilih (Penuh)" : "Pilih Kelas"}
              </>
            )}
          </button>
        </div>
      </div>
    </div>
  );
}

function SelectedCourseItem({
  item,
  isDraftEditable,
  isRemoving,
  onRemove,
}: {
  item: KrsCourseClassItem;
  isDraftEditable: boolean;
  isRemoving: boolean;
  onRemove: () => void;
}) {
  return (
    <div className="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-2 text-xs hover:bg-slate-50 transition">
      <div className="flex items-start justify-between gap-2">
        <div>
          <div className="flex items-center gap-2">
            <span className="font-mono text-[11px] font-bold text-slate-600 bg-white px-1.5 py-0.5 rounded border border-slate-200">
              {item.course?.code}
            </span>
            <span className="font-semibold text-blue-700 bg-blue-50 px-2 py-0.5 rounded">
              {item.credits_snapshot} SKS
            </span>
            <span className="font-bold text-slate-700">Kelas {item.class_code}</span>
          </div>
          <h5 className="font-bold text-slate-900 text-sm mt-1">{item.course?.name}</h5>
        </div>

        {isDraftEditable && (
          <button
            onClick={onRemove}
            disabled={isRemoving}
            className="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition"
            title="Hapus mata kuliah ini"
          >
            <Trash2 className="h-4 w-4" />
          </button>
        )}
      </div>

      <div className="flex flex-wrap items-center gap-x-3 text-[11px] text-slate-500">
        <span>{item.lecturer?.name || "Dosen Belum Ditentukan"}</span>
        {item.schedules.length > 0 && (
          <span>
            {DAYS.find((d) => d.id === item.schedules[0].day_of_week)?.name},{" "}
            {item.schedules[0].start_time?.slice(0, 5)} - {item.schedules[0].end_time?.slice(0, 5)}
          </span>
        )}
      </div>
    </div>
  );
}

function ScheduleTimetablePreview({ items }: { items: KrsCourseClassItem[] }) {
  // Map items into schedule blocks by day
  const dayScheduleMap = useMemo(() => {
    const map: Record<number, Array<{ item: KrsCourseClassItem; schedule: KrsScheduleItem }>> = {
      1: [],
      2: [],
      3: [],
      4: [],
      5: [],
      6: [],
    };

    items.forEach((item) => {
      item.schedules.forEach((sch) => {
        if (map[sch.day_of_week]) {
          map[sch.day_of_week].push({ item, schedule: sch });
        }
      });
    });

    return map;
  }, [items]);

  return (
    <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 pt-1">
      {DAYS.map((day) => {
        const classesOnDay = dayScheduleMap[day.id] || [];

        return (
          <div key={day.id} className="rounded-xl border border-slate-200 bg-slate-50/50 p-3 space-y-2 min-h-[140px]">
            <div className="text-xs font-bold text-slate-700 pb-1.5 border-b border-slate-200 flex justify-between items-center">
              <span>{day.name}</span>
              <span className="text-[10px] text-slate-400 font-normal">
                {classesOnDay.length} Kelas
              </span>
            </div>

            {classesOnDay.length === 0 ? (
              <p className="text-[11px] text-slate-400 italic pt-3 text-center">Tidak ada jadwal</p>
            ) : (
              classesOnDay.map(({ item, schedule }) => (
                <div
                  key={schedule.id}
                  className="rounded-lg bg-blue-50 border border-blue-200 p-2 text-xs space-y-1 shadow-xs"
                >
                  <p className="font-bold text-blue-900 text-[11px] leading-tight line-clamp-1">
                    {item.course?.name}
                  </p>
                  <div className="flex items-center justify-between text-[10px] text-blue-700">
                    <span>Kelas {item.class_code}</span>
                    <span>{schedule.room?.code}</span>
                  </div>
                  <div className="text-[10px] text-slate-500 font-medium">
                    {schedule.start_time?.slice(0, 5)} - {schedule.end_time?.slice(0, 5)}
                  </div>
                </div>
              ))
            )}
          </div>
        );
      })}
    </div>
  );
}
