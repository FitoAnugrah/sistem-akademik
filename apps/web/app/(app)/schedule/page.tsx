"use client";

import React, { useState } from "react";
import { useQuery } from "@tanstack/react-query";
import Link from "next/link";
import {
  Clock,
  MapPin,
  User,
  LayoutGrid,
  List,
  Filter,
  ArrowRight,
} from "lucide-react";
import { getStudentSchedules, getAcademicPeriods } from "@/lib/api/student";
import { PageHeader } from "@/components/common/PageHeader";
import { ScheduleCard } from "@/components/schedule/ScheduleCard";
import { EmptyState } from "@/components/common/EmptyState";
import { ErrorState } from "@/components/common/ErrorState";
import { CardSkeleton } from "@/components/common/LoadingSkeleton";
import { Button } from "@/components/ui/button";
import { cn } from "@/lib/utils";

const DAY_NAMES = [
  { id: 1, name: "Senin" },
  { id: 2, name: "Selasa" },
  { id: 3, name: "Rabu" },
  { id: 4, name: "Kamis" },
  { id: 5, name: "Jumat" },
  { id: 6, name: "Sabtu" },
];

export default function SchedulePage() {
  const [viewMode, setViewMode] = useState<"weekly" | "list">("weekly");
  const [selectedDay, setSelectedDay] = useState<number | null>(null);
  const [selectedPeriodId, setSelectedPeriodId] = useState<string>("");

  // Fetch academic periods for the selector
  const { data: periods } = useQuery({
    queryKey: ["academic-periods"],
    queryFn: getAcademicPeriods,
  });

  // Fetch schedules
  const {
    data: schedules,
    isLoading,
    isError,
    refetch,
  } = useQuery({
    queryKey: ["student-schedules", selectedPeriodId, selectedDay],
    queryFn: () =>
      getStudentSchedules({
        academic_period_id: selectedPeriodId || undefined,
        day_of_week: selectedDay || undefined,
      }),
  });

  // Group schedules by day of week
  const groupedByDay = React.useMemo(() => {
    if (!schedules) return {};
    return schedules.reduce((acc, schedule) => {
      const day = schedule.day_of_week;
      if (!acc[day]) acc[day] = [];
      acc[day].push(schedule);
      return acc;
    }, {} as Record<number, typeof schedules>);
  }, [schedules]);

  return (
    <div className="space-y-6">
      <PageHeader
        title="Jadwal Perkuliahan"
        description="Jadwal sesi perkuliahan aktif untuk program studi Anda."
        actions={
          <div className="flex items-center gap-2">
            {/* View Mode Toggle */}
            <div className="flex items-center rounded-lg border bg-muted/40 p-1">
              <button
                type="button"
                onClick={() => setViewMode("weekly")}
                className={cn(
                  "flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-medium transition-all",
                  viewMode === "weekly"
                    ? "bg-background text-foreground shadow-sm"
                    : "text-muted-foreground hover:text-foreground"
                )}
                aria-label="Tampilan Mingguan"
              >
                <LayoutGrid className="size-3.5" />
                <span className="hidden sm:inline">Mingguan</span>
              </button>
              <button
                type="button"
                onClick={() => setViewMode("list")}
                className={cn(
                  "flex items-center gap-1.5 rounded-md px-2.5 py-1.5 text-xs font-medium transition-all",
                  viewMode === "list"
                    ? "bg-background text-foreground shadow-sm"
                    : "text-muted-foreground hover:text-foreground"
                )}
                aria-label="Tampilan Daftar"
              >
                <List className="size-3.5" />
                <span className="hidden sm:inline">Daftar</span>
              </button>
            </div>
          </div>
        }
      />

      {/* Filters: Academic Period Selector & Day Filter Tabs */}
      <div className="flex flex-col gap-3 rounded-xl border bg-card p-4 sm:flex-row sm:items-center sm:justify-between">
        {/* Day Filter Pills */}
        <div className="flex flex-wrap items-center gap-1.5">
          <button
            type="button"
            onClick={() => setSelectedDay(null)}
            className={cn(
              "rounded-lg px-3 py-1.5 text-xs font-medium transition-colors",
              selectedDay === null
                ? "bg-primary text-primary-foreground font-semibold shadow-xs"
                : "bg-muted/60 text-muted-foreground hover:bg-muted hover:text-foreground"
            )}
          >
            Semua Hari
          </button>
          {DAY_NAMES.map((d) => (
            <button
              key={d.id}
              type="button"
              onClick={() => setSelectedDay(selectedDay === d.id ? null : d.id)}
              className={cn(
                "rounded-lg px-3 py-1.5 text-xs font-medium transition-colors",
                selectedDay === d.id
                  ? "bg-primary text-primary-foreground font-semibold shadow-xs"
                  : "bg-muted/60 text-muted-foreground hover:bg-muted hover:text-foreground"
              )}
            >
              {d.name}
            </button>
          ))}
        </div>

        {/* Academic Period Selector */}
        {periods && periods.length > 0 && (
          <div className="flex items-center gap-2">
            <Filter className="size-3.5 text-muted-foreground" />
            <select
              value={selectedPeriodId}
              onChange={(e) => setSelectedPeriodId(e.target.value)}
              className="rounded-lg border bg-background px-3 py-1.5 text-xs font-medium text-foreground focus:outline-hidden focus:ring-2 focus:ring-primary/20"
              aria-label="Pilih Periode Akademik"
            >
              <option value="">Periode Aktif</option>
              {periods.map((p) => (
                <option key={p.id} value={p.id}>
                  {p.name} ({p.status})
                </option>
              ))}
            </select>
          </div>
        )}
      </div>

      {/* Content Area */}
      {isLoading ? (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <CardSkeleton />
          <CardSkeleton />
          <CardSkeleton />
        </div>
      ) : isError ? (
        <ErrorState
          title="Gagal Memuat Jadwal"
          description="Terjadi kesalahan saat memuat data jadwal perkuliahan."
          onRetry={() => refetch()}
        />
      ) : !schedules || schedules.length === 0 ? (
        <EmptyState
          title="Jadwal Resmi Belum Tersedia"
          description={
            selectedDay !== null
              ? `Tidak ada sesi perkuliahan pada hari ${DAY_NAMES.find((d) => d.id === selectedDay)?.name}.`
              : "Jadwal resmi belum tersedia. Silakan lengkapi dan tunggu persetujuan KRS untuk periode aktif."
          }
          action={
            selectedDay === null ? (
              <Link href="/krs">
                <Button size="sm" className="gap-1.5">
                  <span>Buka Halaman KRS</span>
                  <ArrowRight className="size-3.5" />
                </Button>
              </Link>
            ) : undefined
          }
        />
      ) : viewMode === "weekly" ? (
        /* Weekly View Grid */
        <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
          {DAY_NAMES.filter((d) => selectedDay === null || selectedDay === d.id).map(
            (day) => {
              const daySchedules = groupedByDay[day.id] || [];
              return (
                <div
                  key={day.id}
                  className="space-y-3 rounded-xl border bg-muted/20 p-4"
                >
                  <div className="flex items-center justify-between border-b pb-2">
                    <h2 className="text-sm font-semibold tracking-tight text-foreground">
                      {day.name}
                    </h2>
                    <span className="rounded-full bg-muted px-2 py-0.5 text-[11px] font-medium text-muted-foreground">
                      {daySchedules.length} Kelas
                    </span>
                  </div>

                  {daySchedules.length === 0 ? (
                    <div className="flex h-28 items-center justify-center rounded-lg border border-dashed p-4 text-center text-xs text-muted-foreground/60">
                      Tidak ada kelas
                    </div>
                  ) : (
                    <div className="space-y-3">
                      {daySchedules.map((schedule) => (
                        <ScheduleCard
                          key={schedule.id}
                          schedule={schedule}
                          compact
                        />
                      ))}
                    </div>
                  )}
                </div>
              );
            }
          )}
        </div>
      ) : (
        /* List View (Table on Desktop, Cards on Mobile) */
        <div className="overflow-hidden rounded-xl border bg-card shadow-xs">
          {/* Desktop Table View */}
          <div className="hidden sm:block">
            <table className="w-full text-left text-sm">
              <thead className="border-b bg-muted/40 text-xs font-semibold uppercase text-muted-foreground">
                <tr>
                  <th className="px-5 py-3">Hari & Waktu</th>
                  <th className="px-5 py-3">Mata Kuliah</th>
                  <th className="px-5 py-3">Kelas / SKS</th>
                  <th className="px-5 py-3">Ruangan</th>
                  <th className="px-5 py-3">Dosen Pengampu</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-border/60">
                {schedules.map((sch) => (
                  <tr
                    key={sch.id}
                    className="transition-colors hover:bg-muted/30"
                  >
                    <td className="px-5 py-4">
                      <div className="font-semibold text-foreground">
                        {sch.day_name}
                      </div>
                      <div className="flex items-center gap-1 text-xs text-muted-foreground">
                        <Clock className="size-3 text-muted-foreground" />
                        <span>
                          {sch.starts_at} - {sch.ends_at}
                        </span>
                      </div>
                    </td>
                    <td className="px-5 py-4">
                      <div className="font-semibold text-foreground">
                        {sch.course.name}
                      </div>
                      <div className="text-xs text-muted-foreground uppercase">
                        {sch.course.code}
                      </div>
                    </td>
                    <td className="px-5 py-4 text-xs font-medium">
                      Kelas {sch.class.class_code} ({sch.course.credits} SKS)
                    </td>
                    <td className="px-5 py-4">
                      <div className="flex items-center gap-1.5 font-medium text-foreground">
                        <MapPin className="size-3 text-muted-foreground" />
                        <span>{sch.room.code}</span>
                      </div>
                      <div className="text-xs text-muted-foreground">
                        {sch.room.building}
                      </div>
                    </td>
                    <td className="px-5 py-4">
                      <div className="flex items-center gap-1.5 text-foreground">
                        <User className="size-3 text-muted-foreground" />
                        <span>{sch.lecturer.full_name}</span>
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>

          {/* Mobile Card List View */}
          <div className="space-y-3 p-4 sm:hidden">
            {schedules.map((sch) => (
              <ScheduleCard key={sch.id} schedule={sch} />
            ))}
          </div>
        </div>
      )}
    </div>
  );
}
