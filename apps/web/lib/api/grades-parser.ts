export interface ClassGradeRow {
  student_id: string;
  nim: string;
  full_name: string;
  grade_id: string | null;
  numeric_value: number | null;
  letter_value: string | null;
  grade_point: number | null;
  status: "draft" | "published" | "not_entered";
  published_at: string | null;
}

/**
 * Normalize GET /api/v1/lecturer/classes/{id}/grades `data` payload
 * (LecturerClassGradeResource collection) into ClassGradeRow[].
 */
export function normalizeClassGradesResponse(raw: unknown): ClassGradeRow[] {
  if (!Array.isArray(raw)) {
    return [];
  }
  return raw as ClassGradeRow[];
}
