import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  // Standalone output for Docker deployment
  output: "standalone",

  // Images: allow API server domain for avatars/photos
  images: {
    remotePatterns: [
      {
        protocol: "https",
        hostname: "akademika.cloudfree.my.id",
        pathname: "/storage/**",
      },
      {
        protocol: "http",
        hostname: "localhost",
        port: "8000",
        pathname: "/storage/**",
      },
    ],
  },

  // Disable powered-by header
  poweredByHeader: false,

  // Compress output
  compress: true,
};

export default nextConfig;
