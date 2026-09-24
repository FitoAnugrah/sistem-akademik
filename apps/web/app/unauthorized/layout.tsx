import type { Metadata } from "next";

export const metadata: Metadata = {
  title: "Akses Ditolak (403)",
  description: "Anda tidak memiliki izin untuk mengakses halaman ini.",
};

export default function UnauthorizedLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  return children;
}
