"use client";

import React, { useState, useCallback } from "react";
import { useQuery } from "@tanstack/react-query";
import {
  BookOpen,
  TrendingUp,
  Award,
  ChevronDown,
  CheckCircle2,
  AlertCircle,
  BarChart3,
  Loader2,
  FileDown,
} from "lucide-react";
import { getStudentKhs, getGradeSummary, downloadKhsPdf } from "@/lib/api/grades";
import { getAcademicPeriods } from "@/lib/api/student";
import { PageHeader } from "@/components/common/PageHeader";
import { ErrorState } from "@/components/common/ErrorState";
import { CardSkeleton } from "@/components/common/LoadingSkeleton";
import type { GradeItem, SemesterHistoryItem } from "@/types/grades";

// ─────────────────────────────────────────────────────────────────────────────
// Helpers
// ─────────────────────────────────────────────────────────────────────────────

/** Map letter grade to a Tailwind-compatible colour class for the badge. */
function getLetterColor(letter: string): string {
  switch (letter) {
    case "A":
      return "bg-emerald-100 text-emerald-800 border-emerald-200";
    case "A-":
      return "bg-emerald-50 text-emerald-700 border-emerald-200";
    case "B+":
      return "bg-blue-100 text-blue-800 border-blue-200";
    case "B":
      return "bg-blue-50 text-blue-700 border-blue-200";
    case "B-":
      return "bg-sky-50 text-sky-700 border-sky-200";
    case "C+":
      return "bg-yellow-100 text-yellow-800 border-yellow-200";
    case "C":
      return "bg-yellow-50 text-yellow-700 border-yellow-200";
    case "D":
      return "bg-orange-100 text-orange-800 border-orange-200";
    case "E":
      return "bg-red-100 text-red-800 border-red-200";
    default:
      return "bg-muted text-muted-foreground border-border";
  }
}

/** Colour for IPK arc / gauge based on grade level. */
function getIpkColor(ipk: number): string {
  if (ipk >= 3.5) return "#10b981"; // emerald
  if (ipk >= 3.0) return "#3b82f6"; // blue
  if (ipk >= 2.5) return "#f59e0b"; // amber
  if (ipk >= 2.0) return "#f97316"; // orange
  return "#ef4444";                  // red
}

/** Format grade point to two decimals. */
function fmt(n: number | null | undefined): string {
  if (n == null) return "—";
  return n.toFixed(2);
}

// ─────────────────────────────────────────────────────────────────────────────
// Sub-components
// ─────────────────────────────────────────────────────────────────────────────

/** Circular SVG arc gauge for IPK. */
function IpkGauge({ ipk, max = 4.0 }: { ipk: number; max?: number }) {
  const radius = 52;
  const stroke = 8;
  const normalizedRadius = radius - stroke / 2;
  const circumference = normalizedRadius * 2 * Math.PI;
  const progress = Math.min(ipk / max, 1);
  const strokeDashoffset = circumference - progress * circumference;
  const color = getIpkColor(ipk);

  return (
    <svg
      height={radius * 2 + stroke}
      width={radius * 2 + stroke}
      className="rotate-[-90deg]"
      aria-label={`IPK gauge: ${ipk.toFixed(2)} dari ${max}`}
    >
      {/* Background track */}
      <circle
        stroke="currentColor"
        className="text-muted"
        fill="transparent"
        strokeWidth={stroke}
        r={normalizedRadius}
        cx={radius + stroke / 2}
        cy={radius + stroke / 2}
      />
      {/* Progress arc */}
      <circle
        stroke={color}
        fill="transparent"
        strokeWidth={stroke}
        strokeLinecap="round"
        strokeDasharray={circumference + " " + circumference}
        style={{ strokeDashoffset, transition: "stroke-dashoffset 0.6s ease" }}
        r={normalizedRadius}
        cx={radius + stroke / 2}
        cy={radius + stroke / 2}
      />
    </svg>
  );
}

/** A single semester history row card. */
function SemesterCard({ semester }: { semester: SemesterHistoryItem }) {
  const ipsColor = getIpkColor(semester.ips);
  return (
    <div className="flex items-center justify-between rounded-xl border border-border bg-card px-4 py-3 transition-colors hover:bg-muted/30">
      <div className="min-w-0">
        <p className="truncate text-sm font-semibold text-foreground">
          {semester.period_name}
        </p>
        <p className="text-xs text-muted-foreground">
          {semester.credits} SKS ditempuh · {semester.passed_credits} SKS lulus
        </p>
      </div>
      <div className="ml-4 shrink-0 text-right">
        <p className="text-xs text-muted-foreground">IPS</p>
        <p className="text-lg font-bold" style={{ color: ipsColor }}>
          {fmt(semester.ips)}
        </p>
      </div>
    </div>
  );
}

/** A published grade row in the KHS table. */
function GradeRow({ grade }: { grade: GradeItem }) {
  const letterClass = getLetterColor(grade.letter_value);
  return (
    <tr className="group border-b border-border transition-colors last:border-0 hover:bg-muted/20">
      <td className="py-3 pl-4 pr-2">
        <div>
          <p className="text-sm font-semibold text-foreground">
            {grade.course.name}
          </p>
          <p className="text-xs text-muted-foreground">{grade.course.code}</p>
        </div>
      </td>
      <td className="px-3 py-3 text-center">
        <span className="inline-flex h-7 w-7 items-center justify-center rounded-full bg-secondary text-xs font-semibold text-secondary-foreground">
          {grade.course.credits}
        </span>
      </td>
      <td className="px-3 py-3 text-center text-sm text-muted-foreground">
        {grade.numeric_value != null ? grade.numeric_value.toFixed(2) : "—"}
      </td>
      <td className="px-3 py-3 text-center">
        <span
          className={`inline-flex items-center rounded-md border px-2.5 py-0.5 text-xs font-bold ${letterClass}`}
        >
          {grade.letter_value}
        </span>
      </td>
      <td className="py-3 pl-2 pr-4 text-center text-sm font-semibold text-foreground">
        {fmt(grade.grade_point)}
      </td>
    </tr>
  );
}

// ─────────────────────────────────────────────────────────────────────────────
// Main page
// ─────────────────────────────────────────────────────────────────────────────

export default function GradesPage() {
  const [selectedPeriodId, setSelectedPeriodId] = useState<string | undefined>(undefined);
  const [isDownloading, setIsDownloading] = useState(false);
  const [downloadError, setDownloadError] = useState<string | null>(null);

  // Fetch academic periods for the selector
  const { data: periods } = useQuery({
    queryKey: ["academic-periods"],
    queryFn: getAcademicPeriods,
    staleTime: 5 * 60_000,
  });

  // Fetch cumulative IPK summary
  const {
    data: summary,
    isLoading: summaryLoading,
    isError: summaryError,
    refetch: refetchSummary,
  } = useQuery({
    queryKey: ["grade-summary"],
    queryFn: getGradeSummary,
    staleTime: 60_000,
  });

  // Fetch KHS (period-specific grades)
  const {
    data: khs,
    isLoading: khsLoading,
    isError: khsError,
    refetch: refetchKhs,
  } = useQuery({
    queryKey: ["grade-khs", selectedPeriodId],
    queryFn: () => getStudentKhs(selectedPeriodId),
    staleTime: 60_000,
  });

  // PDF download handler
  const handleDownloadPdf = useCallback(async () => {
    const periodId = selectedPeriodId ?? khs?.academic_period_id;
    if (!periodId) return;

    setIsDownloading(true);
    setDownloadError(null);
    try {
      const blob = await downloadKhsPdf(periodId);
      const url = URL.createObjectURL(blob);
      const a = document.createElement("a");
      a.href = url;
      const periodCode = khs?.academic_period_code ?? periodId;
      a.download = `KHS-${periodCode}.pdf`;
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      URL.revokeObjectURL(url);
    } catch {
      setDownloadError("Gagal mengunduh KHS. Coba lagi.");
    } finally {
      setIsDownloading(false);
    }
  }, [selectedPeriodId, khs]);

  // ── Loading state ──
  if (summaryLoading || khsLoading) {
    return (
      <div className="space-y-8">
        <div className="space-y-2">
          <div className="h-8 w-64 animate-pulse rounded-md bg-muted" />
          <div className="h-4 w-80 animate-pulse rounded-md bg-muted" />
        </div>
        <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
          <CardSkeleton />
          <div className="lg:col-span-2 space-y-4">
            <CardSkeleton />
            <CardSkeleton />
          </div>
        </div>
      </div>
    );
  }

  // ── Error state ──
  if (summaryError || khsError) {
    return (
      <ErrorState
        title="Gagal memuat data nilai"
        description="Terjadi kesalahan saat mengambil data nilai akademik."
        onRetry={() => {
          void refetchSummary();
          void refetchKhs();
        }}
      />
    );
  }

  const ipk = summary?.ipk ?? 0;
  const ipkColor = getIpkColor(ipk);
  const totalAttempted = summary?.total_credits_attempted ?? 0;
  const totalPassed = summary?.total_credits_passed ?? 0;
  const semesters = summary?.semesters ?? [];
  const grades = khs?.grades ?? [];
  const ips = khs?.ips ?? 0;
  const periodCredits = khs?.total_credits ?? 0;
  const periodPassed = khs?.total_passed_credits ?? 0;

  return (
    <div className="space-y-8">
      <PageHeader
        title="Nilai Akademik"
        description="Kartu Hasil Studi (KHS) dan rekap IPK kumulatif."
      />

      {/* ── Row 1: IPK Summary + Semester History ── */}
      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {/* IPK Card */}
        <div className="flex flex-col rounded-2xl border border-border bg-card p-6 shadow-sm">
          {/* Header */}
          <div className="mb-4 flex items-center gap-2">
            <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-accent">
              <Award className="h-4 w-4 text-accent-foreground" />
            </span>
            <h2 className="text-sm font-semibold uppercase tracking-wide text-muted-foreground">
              IPK Kumulatif
            </h2>
          </div>

          {/* Gauge */}
          <div className="relative mx-auto my-4 flex items-center justify-center">
            <IpkGauge ipk={ipk} />
            <div className="absolute inset-0 flex flex-col items-center justify-center">
              <p className="text-3xl font-black" style={{ color: ipkColor }}>
                {fmt(ipk)}
              </p>
              <p className="text-xs text-muted-foreground">dari 4,00</p>
            </div>
          </div>

          {/* Stats */}
          <div className="mt-4 grid grid-cols-2 gap-3">
            <div className="rounded-xl bg-muted/50 p-3 text-center">
              <p className="text-xs text-muted-foreground">SKS Ditempuh</p>
              <p className="mt-0.5 text-xl font-bold text-foreground">
                {totalAttempted}
              </p>
            </div>
            <div className="rounded-xl bg-muted/50 p-3 text-center">
              <p className="text-xs text-muted-foreground">SKS Lulus</p>
              <p className="mt-0.5 text-xl font-bold text-foreground">
                {totalPassed}
              </p>
            </div>
          </div>
        </div>

        {/* Semester History */}
        <div className="flex flex-col rounded-2xl border border-border bg-card p-6 shadow-sm lg:col-span-2">
          <div className="mb-4 flex items-center gap-2">
            <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-accent">
              <BarChart3 className="h-4 w-4 text-accent-foreground" />
            </span>
            <h2 className="text-sm font-semibold uppercase tracking-wide text-muted-foreground">
              Riwayat IPS Per Semester
            </h2>
          </div>

          {semesters.length === 0 ? (
            <div className="flex flex-1 flex-col items-center justify-center gap-2 py-8 text-center">
              <TrendingUp className="h-10 w-10 text-muted-foreground/40" />
              <p className="text-sm text-muted-foreground">
                Belum ada riwayat nilai semester yang dipublikasikan.
              </p>
            </div>
          ) : (
            <div className="space-y-2 overflow-y-auto">
              {semesters.map((sem) => (
                <SemesterCard key={sem.period_id} semester={sem} />
              ))}
            </div>
          )}
        </div>
      </div>

      {/* ── Row 2: KHS per-period ── */}
      <div className="rounded-2xl border border-border bg-card shadow-sm">
        {/* KHS Header */}
        <div className="flex flex-col gap-4 border-b border-border px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
          <div className="flex items-center gap-2">
            <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-accent">
              <BookOpen className="h-4 w-4 text-accent-foreground" />
            </span>
            <div>
              <h2 className="text-sm font-semibold text-foreground">
                Kartu Hasil Studi (KHS)
              </h2>
              {khs && (
                <p className="text-xs text-muted-foreground">
                  {khs.academic_period_name}
                </p>
              )}
            </div>
          </div>

          {/* Controls: period selector + download */}
          <div className="flex flex-wrap items-center gap-2">
            {/* Period selector */}
            {periods && periods.length > 0 && (
              <div className="relative">
                <select
                  id="period-selector"
                  className="h-9 appearance-none rounded-lg border border-border bg-background pl-3 pr-8 text-sm text-foreground focus:outline-none focus:ring-2 focus:ring-ring"
                  value={selectedPeriodId ?? ""}
                  onChange={(e) =>
                    setSelectedPeriodId(e.target.value || undefined)
                  }
                  aria-label="Pilih semester"
                >
                  <option value="">Semester Aktif</option>
                  {periods.map((p) => (
                    <option key={p.id} value={p.id}>
                      {p.name}
                    </option>
                  ))}
                </select>
                <ChevronDown className="pointer-events-none absolute right-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-muted-foreground" />
              </div>
            )}

            {/* Download PDF */}
            <button
              id="download-khs-pdf"
              onClick={handleDownloadPdf}
              disabled={isDownloading || !khs?.academic_period_id}
              className="inline-flex h-9 items-center gap-1.5 rounded-lg bg-primary px-3 text-sm font-medium text-primary-foreground transition-opacity hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50"
              aria-label="Unduh KHS sebagai PDF"
            >
              {isDownloading ? (
                <Loader2 className="h-3.5 w-3.5 animate-spin" />
              ) : (
                <FileDown className="h-3.5 w-3.5" />
              )}
              <span>{isDownloading ? "Mengunduh…" : "Unduh PDF"}</span>
            </button>
          </div>
        </div>

        {/* Download error banner */}
        {downloadError && (
          <div className="flex items-center gap-2 border-b border-border bg-destructive/10 px-6 py-2 text-sm text-destructive">
            <AlertCircle className="h-4 w-4 shrink-0" />
            <span>{downloadError}</span>
          </div>
        )}

        {/* KHS Stats bar */}
        {khs && (
          <div className="grid grid-cols-3 divide-x divide-border border-b border-border px-0">
            <div className="px-6 py-3 text-center">
              <p className="text-xs text-muted-foreground">SKS Semester</p>
              <p className="text-lg font-bold text-foreground">{periodCredits}</p>
            </div>
            <div className="px-6 py-3 text-center">
              <p className="text-xs text-muted-foreground">SKS Lulus</p>
              <p className="text-lg font-bold text-foreground">{periodPassed}</p>
            </div>
            <div className="px-6 py-3 text-center">
              <p className="text-xs text-muted-foreground">IPS</p>
              <p
                className="text-lg font-bold"
                style={{ color: getIpkColor(ips) }}
              >
                {fmt(ips)}
              </p>
            </div>
          </div>
        )}

        {/* Grades table */}
        {grades.length === 0 ? (
          <div className="flex flex-col items-center justify-center gap-3 px-6 py-12 text-center">
            <BookOpen className="h-12 w-12 text-muted-foreground/30" />
            <div>
              <p className="font-medium text-foreground">
                Belum ada nilai yang dipublikasikan
              </p>
              <p className="mt-1 text-sm text-muted-foreground">
                Nilai akan muncul di sini setelah dosen memublikasikan hasil
                penilaian.
              </p>
            </div>
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full min-w-[560px] text-left" aria-label="Tabel KHS">
              <thead>
                <tr className="border-b border-border bg-muted/30">
                  <th className="py-2.5 pl-4 pr-2 text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                    Mata Kuliah
                  </th>
                  <th className="px-3 py-2.5 text-center text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                    SKS
                  </th>
                  <th className="px-3 py-2.5 text-center text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                    Nilai Angka
                  </th>
                  <th className="px-3 py-2.5 text-center text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                    Nilai Huruf
                  </th>
                  <th className="py-2.5 pl-2 pr-4 text-center text-xs font-semibold uppercase tracking-wide text-muted-foreground">
                    Bobot Mutu
                  </th>
                </tr>
              </thead>
              <tbody>
                {grades.map((g) => (
                  <GradeRow key={g.id} grade={g} />
                ))}
              </tbody>
            </table>
          </div>
        )}

        {/* Published-only notice */}
        {grades.length > 0 && (
          <div className="flex items-center gap-1.5 border-t border-border px-6 py-3 text-xs text-muted-foreground">
            <CheckCircle2 className="h-3.5 w-3.5 shrink-0 text-success" />
            <span>
              Menampilkan nilai yang telah dipublikasikan oleh dosen pengampu.
            </span>
          </div>
        )}
      </div>
    </div>
  );
}
