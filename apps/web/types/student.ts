/**
 * Student Domain TypeScript Definitions.
 *
 * Established in Phase 4 for Student Profile, Dashboard, and Schedule.
 */

export interface StudentProgramSummary {
  id: string;
  code: string;
  name: string;
  degree: string;
  faculty?: {
    id: string;
    code: string;
    name: string;
  };
  faculty_name?: string;
}

export interface StudentProfile {
  id: string;
  nim: string;
  full_name: string;
  email?: string;
  gender: string;
  birth_date?: string | null;
  phone?: string | null;
  address?: string | null;
  photo_path?: string | null;
  entry_year: number;
  current_semester: number;
  academic_status: string;
  program?: StudentProgramSummary;
  created_at?: string;
  updated_at?: string;
}

export interface UpdateProfilePayload {
  phone?: string | null;
  address?: string | null;
  gender?: string;
  birth_date?: string | null;
}

export interface KpiMetric {
  value: string | number | null;
  label: string;
  is_available: boolean;
  note?: string;
}

export interface StudentDashboardSummary {
  student: {
    id: string;
    nim: string;
    full_name: string;
    entry_year: number;
    current_semester: number;
    academic_status: string;
    program: StudentProgramSummary;
  };
  academic_period?: {
    id: string;
    code: string;
    name: string;
    status: string;
  } | null;
  kpi: {
    semester: KpiMetric;
    academic_status: KpiMetric;
    gpa: KpiMetric;
    total_credits: KpiMetric;
    active_billing: KpiMetric;
  };
  next_schedule?: StudentScheduleItem | null;
  krs: {
    status: string;
    label: string;
    is_available: boolean;
  };
  billing: {
    status: string;
    label: string;
    is_available: boolean;
  };
  recent_documents: unknown[];
  recent_notifications: unknown[];
}

export interface StudentScheduleItem {
  id: string;
  day_of_week: number;
  day_name: string;
  starts_at: string;
  ends_at: string;
  course: {
    id: string;
    code: string;
    name: string;
    credits: number;
  };
  class: {
    id: string;
    class_code: string;
    capacity: number;
    enrolled_count: number;
  };
  lecturer: {
    id: string;
    full_name: string;
    lecturer_number: string;
  };
  room: {
    id: string;
    code: string;
    name: string;
    building: string;
  };
  academic_period?: {
    id: string;
    code: string;
    name: string;
  };
}

