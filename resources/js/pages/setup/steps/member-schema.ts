import { z } from "zod";

export const memberSchema = z.object({
    nrp: z
        .string()
        .trim()
        .min(1, "NRP wajib diisi.")
        .max(30, "NRP maksimal 30 karakter."),
    name: z
        .string()
        .trim()
        .min(1, "Nama wajib diisi untuk akun baru.")
        .max(100, "Nama maksimal 100 karakter."),
    email: z
        .string()
        .trim()
        .max(150, "Email maksimal 150 karakter.")
        .refine(
            (value) => value === "" || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value),
            "Format email tidak valid.",
        ),
    position_title: z.string().min(1, "Jabatan wajib dipilih."),
    job_title_level: z
        .string()
        .refine(
            (value) => value === "3" || value === "4",
            "Pilih jabatan level 3 atau 4.",
        ),
});
