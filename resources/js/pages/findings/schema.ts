import { z } from "zod";

export const findingSchema = z.object({
    group_id: z
        .string({ error: "Kelompok SIR wajib dipilih." })
        .min(1, "Kelompok SIR wajib dipilih."),

    category_id: z
        .string({ error: "Kategori wajib dipilih." })
        .min(1, "Kategori wajib dipilih."),

    inspector_name: z
        .string({ error: "Nama inspector wajib diisi." })
        .min(1, "Nama inspector wajib diisi.")
        .max(100, "Nama inspector maksimal 100 karakter."),

    inspector_position: z
        .string()
        .max(100, "Jabatan maksimal 100 karakter.")
        .optional()
        .or(z.literal("")),

    inspected_at: z
        .string({ error: "Tanggal & waktu wajib diisi." })
        .min(1, "Tanggal & waktu wajib diisi."),

    work_package_id: z
        .string({ error: "Nama pekerjaan wajib dipilih." })
        .min(1, "Nama pekerjaan wajib dipilih."),
    work_area_id: z
        .string({ error: "Area pekerjaan wajib dipilih." })
        .min(1, "Area pekerjaan wajib dipilih."),

    description: z
        .string({ error: "Uraian temuan wajib diisi." })
        .min(1, "Uraian temuan wajib diisi.")
        .max(5000, "Uraian temuan maksimal 5000 karakter."),

    follow_up: z
        .string()
        .max(5000, "Tindak lanjut maksimal 5000 karakter.")
        .optional()
        .or(z.literal("")),

    photos: z
        .array(z.instanceof(File))
        .min(1, "Minimal 1 foto wajib diunggah.")
        .max(5, "Maksimal 5 foto per temuan."),

    captions: z.array(z.string().max(200).or(z.literal(""))).optional(),
});

export type FindingForm = z.infer<typeof findingSchema>;

export function defaultValues(
    inspector: {
        name: string;
        position: string | null;
    },
    groups: Array<{ id: number }> = [],
): FindingForm {
    // Format datetime-local: "yyyy-MM-ddTHH:mm"
    const now = new Date();
    const pad = (n: number) => String(n).padStart(2, "0");
    const local = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}T${pad(now.getHours())}:${pad(now.getMinutes())}`;

    return {
        group_id:           groups[0] ? String(groups[0].id) : "",
        category_id:        "",
        inspector_name:     inspector.name,
        inspector_position: inspector.position ?? "",
        inspected_at:       local,
        work_package_id:    "",
        work_area_id:       "",
        description:        "",
        follow_up:          "",
        photos:             [],
        captions:           [],
    };
}
