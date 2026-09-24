import { Clock, MapPin, User } from "lucide-react";
import type { StudentScheduleItem } from "@/types/student";
import { cn } from "@/lib/utils";

interface ScheduleCardProps {
  schedule: StudentScheduleItem;
  className?: string;
  compact?: boolean;
}

export function ScheduleCard({
  schedule,
  className,
  compact = false,
}: ScheduleCardProps) {
  return (
    <div
      className={cn(
        "group relative flex flex-col justify-between rounded-xl border bg-card p-4 transition-all duration-200 hover:border-primary/40 hover:shadow-sm sm:p-5",
        className
      )}
    >
      <div>
        {/* Top badges: Time & Class */}
        <div className="flex items-center justify-between gap-2">
          <div className="flex items-center gap-1.5 rounded-md bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary">
            <Clock className="size-3.5" />
            <span>
              {schedule.starts_at} - {schedule.ends_at}
            </span>
          </div>
          <span className="rounded-md border bg-muted/60 px-2 py-0.5 text-xs font-medium text-muted-foreground">
            Kelas {schedule.class.class_code} • {schedule.course.credits} SKS
          </span>
        </div>

        {/* Course info */}
        <div className="mt-3">
          <div className="text-xs font-medium uppercase tracking-wider text-muted-foreground">
            {schedule.course.code}
          </div>
          <h3 className="mt-0.5 text-base font-semibold tracking-tight text-foreground sm:text-lg">
            {schedule.course.name}
          </h3>
        </div>
      </div>

      {/* Footer details: Room & Lecturer */}
      <div className={cn("mt-4 space-y-1.5 border-t border-border/60 pt-3 text-xs text-muted-foreground", compact && "mt-2 pt-2")}>
        <div className="flex items-center gap-2">
          <MapPin className="size-3.5 shrink-0 text-muted-foreground/70" />
          <span className="font-medium text-foreground/90">
            {schedule.room.code}
          </span>
          <span className="truncate text-muted-foreground">
            ({schedule.room.building})
          </span>
        </div>

        <div className="flex items-center gap-2">
          <User className="size-3.5 shrink-0 text-muted-foreground/70" />
          <span className="truncate font-medium text-foreground/90">
            {schedule.lecturer.full_name}
          </span>
        </div>
      </div>
    </div>
  );
}
