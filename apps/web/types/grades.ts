/**
 * Grade domain types for the Academic Portal.
 * Mirrors GradeController, LecturerGradeController, and GradeEntry API Resources.
 *
 * Project-confirmed grading scale:
 *   A  = 4.00 (85–100)
 *   A- = 3.75 (80–84.99)
 *   B+ = 3.50 (75–79.99)
 *   B  = 3.00 (70–74.99)
 *   B- = 2.75 (65–69.99)
 *   C+ = 2.50 (60–64.99)
 *   C  = 2.00 (55–59.99)
 *   D  = 1.00 (40–54.99)
 *   E  = 0.00 (0–39.99)
 */

// ============================================================
// Grade letter scale — all 9 confirmed tiers
// ============================================================

export type GradeLetter = "A" | "A-" | "B+" | "B" | "B-" | "C+" | "C" | "D" | "E";

/** Grade point values for each confirmed letter. */
export const GRADE_POINT: Record<GradeLetter, number> = {
  A:   4.00,
  "A-": 3.75,
  "B+": 3.50,
  B:   3.00,
  "B-": 2.75,
  "C+": 2.50,
  C:   2.00,
  D:   1.00,
  E:   0.00,
};

// ============================================================
// Student-facing grade types (published grades only)
// ============================================================

/** A single published grade row in the KHS table. */
export interface GradeItem {
  /** UUID of the grade record */
  id: string;
  course: {
    id: string;
    code: string;
    name: string;
    credits: number;
  };
  course_class: {
    id: string;
    class_code: string;
  };
  /** Numeric score 0.00–100.00. Null if entered by letter only. */
  numeric_value: number | null;
  /** Project-confirmed letter grade. */
  letter_value: GradeLetter;
  /** Grade point on 4.00 scale. */
  grade_point: number;
  /** ISO timestamp of publication. */
  published_at: string;
}

/** KHS (Kartu Hasil Studi) for one academic period. */
export interface KhsData {
  academic_period_id: string;
  academic_period_code: string;
  academic_period_name: string;
  /** Total credits attempted this period (published only). */
  total_credits: number;
  /** Credits passed (grade point >= 1.00) this period. */
  total_passed_credits: number;
  total_quality_points: number;
  /** Semester GPA (IPS). */
  ips: number;
  /** Published grade rows for this period. */
  grades: GradeItem[];
}

/** One semester entry in the cumulative IPK history. */
export interface SemesterHistoryItem {
  period_id: string;
  period_code: string;
  period_name: string;
  /** Credits attempted in this semester (published only). */
  credits: number;
  /** Credits passed in this semester. */
  passed_credits: number;
  /** Semester GPA (IPS). */
  ips: number;
}

/** Cumulative academic performance summary (IPK). */
export interface GradeSummary {
  /** Cumulative GPA (IPK), using best-attempt retake policy. */
  ipk: number;
  /** Total credits attempted (unique courses, best attempt). */
  total_credits_attempted: number;
  /** Total credits passed (grade point >= 1.00). */
  total_credits_passed: number;
  total_quality_points: number;
  /** IPS history per semester, ordered chronologically. */
  semesters: SemesterHistoryItem[];
}

// ============================================================
// Lecturer-facing grade types
// ============================================================

/** Grade entry row as seen by a lecturer for a class roster. */
export interface LecturerStudentGradeRow {
  student_id: string;
  nim: string;
  full_name: string;
  grade_id: string | null;
  numeric_value: number | null;
  letter_value: GradeLetter | null;
  grade_point: number | null;
  /** "draft" | "published" | "not_entered" */
  status: "draft" | "published" | "not_entered";
  published_at: string | null;
}

/** Class summary item in the lecturer's class list. */
export interface LecturerClassSummary {
  id: string;
  class_code: string;
  course: {
    id: string;
    code: string;
    name: string;
    credits: number;
  };
  academic_period: {
    id: string;
    code: string;
    name: string;
  };
  enrolled_count: number;
  draft_count: number;
  published_count: number;
  is_fully_published: boolean;
}

// ============================================================
// Grade entry payloads
// ============================================================

export interface GradeEntryRow {
  student_id: string;
  numeric_value?: number | null;
  letter_value?: GradeLetter | null;
}
