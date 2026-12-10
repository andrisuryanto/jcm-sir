import { z } from "zod";

import type {
    MemoCreateInspection,
    MemoEditData,
    WorkPackageOption,
} from "@/types";

export const memoSchema = z.object({
    inspection_id: z.string().min(1, "SIR sumber tidak valid."),
    aspect_ids: z
        .array(z.string(), { error: "Aspek memo wajib dipilih." })
        .min(1, "Pilih minimal satu aspek memo."),
    addressee: z
        .string({ error: "Kepada Yth wajib diisi." })
        .min(1, "Kepada Yth wajib diisi.")
        .max(150, "Kepada Yth maksimal 150 karakter."),
    attention_to: z
        .string()
        .max(150, "Perhatian maksimal 150 karakter.")
        .optional()
        .or(z.literal("")),
    work_package_id: z.string().optional().or(z.literal("")),
    work_name: z
        .string()
        .max(150, "Nama pekerjaan maksimal 150 karakter.")
        .optional()
        .or(z.literal("")),
    work_area: z
        .string({ error: "Area pekerjaan wajib diisi." })
        .min(1, "Area pekerjaan wajib diisi.")
        .max(150, "Area pekerjaan maksimal 150 karakter."),
    body: z
        .string({ error: "Isi pesan memo wajib diisi." })
        .min(1, "Isi pesan memo wajib diisi.")
        .max(5000, "Isi pesan memo maksimal 5000 karakter."),
    instruction: z
        .string({ error: "Instruksi wajib diisi." })
        .min(1, "Instruksi wajib diisi.")
        .max(5000, "Instruksi maksimal 5000 karakter."),
    cc: z.array(z.string().max(50)),
    deadline_days: z
        .number({ error: "Batas tindak lanjut wajib diisi." })
        .int("Batas tindak lanjut harus bilangan bulat.")
        .min(1, "Batas tindak lanjut minimal 1 hari.")
        .max(365, "Batas tindak lanjut maksimal 365 hari."),
    issued_at: z
        .string({ error: "Tanggal dikeluarkan wajib diisi." })
        .min(1, "Tanggal dikeluarkan wajib diisi."),
    source_photo_ids: z.array(z.number()),
    photos: z.array(z.instanceof(File)).max(5, "Maksimal 5 foto tambahan."),
    captions: z.array(z.string().max(200).or(z.literal(""))),
});

export type MemoForm = z.infer<typeof memoSchema>;

function escapeHtml(value: string): string {
    return value
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

/**
 * Isi pesan memo default dibentuk sebagai kalimat surat, bukan menempelkan
 * uraian SIR apa adanya. Tujuannya agar paragraf setelah "Dengan hormat,"
 * tetap mengalir dan tidak terasa seperti potongan formulir.
 */
export function memoBodyFromInspection(
    inspection: MemoCreateInspection,
): string {
    const description = inspection.description?.trim() ?? "";

    if (description === "") {
        return "";
    }

    const workArea = inspection.work_area?.trim() ?? "";
    const opening =
        workArea === ""
            ? "<p>Berdasarkan hasil inspeksi, ditemukan hal-hal sebagai berikut:</p>"
            : `<p>Berdasarkan hasil inspeksi pada area <strong>${escapeHtml(workArea)}</strong>, ditemukan hal-hal sebagai berikut:</p>`;

    // Jangan melampaui batas validasi backend bila uraian SIR sudah sangat panjang.
    if (description.length + opening.length > 5000) {
        return description;
    }

    return `${opening}${description}`;
}

export function defaultValues(
    inspection: MemoCreateInspection,
    memo?: MemoEditData | null,
    workPackages: WorkPackageOption[] = [],
): MemoForm {
    const now = new Date();
    const pad = (value: number) => String(value).padStart(2, "0");
    const today = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
    const selectedPackageId = memo?.work_package_id ?? inspection.work_package_id ?? null;
    const selectedPackage =
        workPackages.find((item) => item.id === selectedPackageId) ?? null;

    if (memo) {
        return {
            inspection_id: String(inspection.id),
            aspect_ids: memo.aspect_ids.map(String),
            addressee: memo.addressee || selectedPackage?.contractor || "",
            attention_to: memo.attention_to ?? selectedPackage?.attention_to ?? "",
            work_package_id:
                memo.work_package_id === null
                    ? ""
                    : String(memo.work_package_id),
            work_name: memo.work_name ?? "",
            work_area: memo.work_area,
            body: memo.body,
            instruction: memo.instruction,
            cc: memo.cc,
            deadline_days: memo.deadline_days,
            issued_at: memo.issued_at || today,
            source_photo_ids: memo.source_photo_ids,
            photos: [],
            captions: [],
        };
    }

    return {
        inspection_id: String(inspection.id),
        aspect_ids: [],
        addressee: selectedPackage?.contractor ?? "",
        attention_to: selectedPackage?.attention_to ?? "",
        work_package_id: selectedPackage ? String(selectedPackage.id) : "",
        work_name: selectedPackage?.name ?? inspection.work_name ?? "",
        work_area: inspection.work_area,
        body: memoBodyFromInspection(inspection),
        instruction: inspection.follow_up ?? "",
        cc: [],
        deadline_days: 7,
        issued_at: today,
        source_photo_ids: inspection.photos.map((photo) => photo.id),
        photos: [],
        captions: [],
    };
}
