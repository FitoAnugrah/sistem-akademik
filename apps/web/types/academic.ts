/**
 * Academic Master Data TypeScript Definitions.
 *
 * Established in Phase 3 as contracts for future frontend phases
 * (e.g. Student Profile, KRS, Schedules, Grades).
 */

export interface Faculty {
  id: string;
  code: string;
  name: string;
  programs_count?: number;
  programs?: Program[];
  created_at?: string;
  updated_at?: string;
}

export interface Program {
  id: string;
  faculty_id: string;
  code: string;
  name: string;
  degree: string;
  max_credits_per_term: number;
  faculty?: Faculty;
  created_at?: string;
  updated_at?: string;
}

export type AcademicPeriodStatus = "upcoming" | "active" | "closed";

export interface AcademicPeriod {
  id: string;
  code: string;
  name: string;
  year: number;
  term: string;
  starts_at: string;
  ends_at: string;
  status: AcademicPeriodStatus;
  created_at?: string;
  updated_at?: string;
}

export interface CoursePrerequisiteSummary {
  id: string;
  code: string;
  name: string;
  credits: number;
  minimum_grade?: string | null;
}

export interface Course {
  id: string;
  code: string;
  name: string;
  credits: number;
  description?: string | null;
  is_active: boolean;
  prerequisites?: CoursePrerequisiteSummary[];
  prerequisite_for?: CoursePrerequisiteSummary[];
  created_at?: string;
  updated_at?: string;
}

export interface Lecturer {
  id: string;
  user_id: string;
  lecturer_number: string;
  full_name: string;
  phone?: string | null;
  email?: string | null;
  created_at?: string;
  updated_at?: string;
}

export interface Room {
  id: string;
  code: string;
  name: string;
  building: string;
  capacity: number;
  created_at?: string;
  updated_at?: string;
}

export type CourseClassStatus = "open" | "closed" | "cancelled";

export interface CourseClass {
  id: string;
  course_id: string;
  academic_period_id: string;
  lecturer_id: string;
  class_code: string;
  capacity: number;
  enrolled_count: number;
  status: CourseClassStatus;
  course?: Course;
  academic_period?: AcademicPeriod;
  lecturer?: Lecturer;
  schedules?: Schedule[];
  created_at?: string;
  updated_at?: string;
}

export interface Schedule {
  id: string;
  course_class_id: string;
  room_id: string;
  day_of_week: number;
  day_name?: string;
  starts_at: string;
  ends_at: string;
  course_class?: CourseClass;
  room?: Room;
  created_at?: string;
  updated_at?: string;
}

export interface MasterDataFilterParams {
  faculty_id?: string;
  academic_period_id?: string;
  course_id?: string;
  lecturer_id?: string;
  room_id?: string;
  day_of_week?: number;
  status?: string;
  is_active?: boolean;
  search?: string;
  page?: number;
  per_page?: number;
}
