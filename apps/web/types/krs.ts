/**
 * KRS (Kartu Rencana Studi) TypeScript Definitions
 * Aligned with Phase 5B/5C domain service and API contracts.
 */

export type KrsStatus = "draft" | "submitted" | "approved" | "rejected";

export type PrerequisiteStatus = "not_required" | "satisfied" | "not_satisfied" | "unavailable";

export interface KrsScheduleItem {
  id: string;
  day_of_week: number;
  start_time: string;
  end_time: string;
  starts_at?: string;
  ends_at?: string;
  room: {
    id: string;
    code: string;
    name: string;
    building?: string | null;
  } | null;
}

export interface KrsCourseClassItem {
  id: string;
  krs_id: string;
  course_class_id: string;
  credits_snapshot: number;
  course: {
    id: string;
    code: string;
    name: string;
    credits: number;
  } | null;
  class_code: string;
  lecturer: {
    id: string;
    name: string;
    lecturer_number?: string;
  } | null;
  schedules: KrsScheduleItem[];
}

export interface KrsAvailableActions {
  can_add: boolean;
  can_remove: boolean;
  can_submit: boolean;
  can_cancel: boolean;
  can_reopen: boolean;
}

export interface CurrentKrs {
  id: string;
  student_id: string;
  status: KrsStatus;
  academic_period: {
    id: string;
    code: string;
    name: string;
    semester?: string;
    academic_year?: string;
    is_active?: boolean;
  } | null;
  total_credits: number;
  max_credits: number;
  submitted_at: string | null;
  approved_at: string | null;
  rejection_reason: string | null;
  available_actions: KrsAvailableActions;
  items: KrsCourseClassItem[];
}

export interface ConflictDetails {
  class_id?: string;
  conflicting_class_id?: string;
  conflicting_course?: string;
  day?: string | number;
  time?: string;
}

export interface KrsAvailableCourse {
  id: string;
  class_code: string;
  status: string;
  capacity: number;
  enrolled_count: number;
  reserved_count: number;
  remaining_seats: number;
  is_full: boolean;
  is_already_selected: boolean;
  is_duplicate_course: boolean;
  has_schedule_conflict: boolean;
  conflict_details: ConflictDetails | null;
  prerequisite_status: PrerequisiteStatus;
  course: {
    id: string;
    code: string;
    name: string;
    credits: number;
  } | null;
  lecturer: {
    id: string;
    name: string;
    lecturer_number?: string;
  } | null;
  schedules: KrsScheduleItem[];
}

export interface KrsHistoryItem {
  id: string;
  status: KrsStatus;
  academic_period: {
    id: string;
    code: string;
    name: string;
    semester?: string;
    academic_year?: string;
  } | null;
  total_credits: number;
  items_count: number;
  submitted_at: string | null;
  approved_at: string | null;
  rejection_reason: string | null;
  created_at?: string;
}
