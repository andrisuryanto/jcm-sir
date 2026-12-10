export type OfflinePhoto = {
    name: string;
    type: string;
    data_url: string;
};

export type OfflineFindingValues = {
    group_id: string;
    category_id: string;
    inspector_name: string;
    inspector_position?: string | null;
    inspected_at: string;
    work_package_id: string;
    work_area_id: string;
    description: string;
    follow_up?: string | null;
    captions?: string[];
    photos?: File[];
};

export type OfflineFindingDraft = {
    id: string;
    values: Omit<OfflineFindingValues, "photos">;
    photos: OfflinePhoto[];
    saved_at: string;
    queued: boolean;
    failure_count: number;
    last_error: string | null;
};

const STORAGE_KEY = "cons.offline-findings.v1";

function storage(): Storage | null {
    try {
        return typeof window === "undefined" ? null : window.localStorage;
    } catch {
        return null;
    }
}

function newId(): string {
    if (typeof crypto !== "undefined" && "randomUUID" in crypto) {
        return crypto.randomUUID();
    }

    return `${Date.now().toString(36)}-${Math.random().toString(36).slice(2)}`;
}

function read(): OfflineFindingDraft[] {
    const store = storage();

    if (store === null) {
        return [];
    }

    try {
        const raw = store.getItem(STORAGE_KEY);

        if (raw === null) {
            return [];
        }

        const parsed: unknown = JSON.parse(raw);

        return Array.isArray(parsed) ? (parsed as OfflineFindingDraft[]) : [];
    } catch {
        return [];
    }
}

function write(items: OfflineFindingDraft[]): boolean {
    const store = storage();

    if (store === null) {
        return false;
    }

    try {
        store.setItem(STORAGE_KEY, JSON.stringify(items));

        return true;
    } catch {
        return false;
    }
}

export function isBrowserOnline(): boolean {
    return typeof navigator === "undefined" ? true : navigator.onLine;
}

export function readOfflineFindingDrafts(): OfflineFindingDraft[] {
    return read().sort((left, right) => {
        if (left.queued !== right.queued) {
            return left.queued ? -1 : 1;
        }

        return right.saved_at.localeCompare(left.saved_at);
    });
}

export function getOfflineFindingDraft(id: string): OfflineFindingDraft | undefined {
    return read().find((item) => item.id === id);
}

export function upsertOfflineFindingDraft(draft: OfflineFindingDraft): boolean {
    const items = read();
    const index = items.findIndex((item) => item.id === draft.id);

    if (index === -1) {
        items.unshift(draft);
    } else {
        items[index] = draft;
    }

    return write(items);
}

export function removeOfflineFindingDraft(id: string): boolean {
    return write(read().filter((item) => item.id !== id));
}

function fileToDataUrl(file: File): Promise<string> {
    if (typeof FileReader === "undefined") {
        return Promise.resolve("");
    }

    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(typeof reader.result === "string" ? reader.result : "");
        reader.onerror = () => reject(reader.error ?? new Error("Gagal membaca foto."));
        reader.readAsDataURL(file);
    });
}

export async function serializeOfflineFindingDraft(
    values: OfflineFindingValues,
    options: { id?: string; queued: boolean } = { queued: false },
): Promise<OfflineFindingDraft> {
    const photos = await Promise.all(
        (values.photos ?? []).map(async (file) => ({
            name: file.name,
            type: file.type || "image/jpeg",
            data_url: await fileToDataUrl(file),
        })),
    );
    const { photos: _photos, ...rest } = values;

    return {
        id: options.id ?? newId(),
        values: {
            ...rest,
            captions: values.captions ?? [],
        },
        photos,
        saved_at: new Date().toISOString(),
        queued: options.queued,
        failure_count: 0,
        last_error: null,
    };
}

function dataUrlToFile(photo: OfflinePhoto): File {
    const [header, encoded] = photo.data_url.split(",");
    const mime = photo.type || header?.match(/:(.*?);/)?.[1] || "image/jpeg";
    const binary = atob(encoded ?? "");
    const bytes = new Uint8Array(binary.length);

    for (let index = 0; index < binary.length; index += 1) {
        bytes[index] = binary.charCodeAt(index);
    }

    return new File([bytes], photo.name, { type: mime });
}

export async function deserializeOfflineFindingDraft(
    draft: OfflineFindingDraft,
): Promise<OfflineFindingValues & { photos: File[] }> {
    return {
        ...draft.values,
        captions: draft.values.captions ?? [],
        photos: draft.photos.map(dataUrlToFile),
    };
}

export async function offlineFindingFormData(draft: OfflineFindingDraft): Promise<FormData> {
    const formData = new FormData();
    const values = draft.values;
    const photos = draft.photos.map(dataUrlToFile);

    formData.append("group_id", values.group_id);
    formData.append("category_id", values.category_id);
    formData.append("inspector_name", values.inspector_name);
    formData.append("inspector_position", values.inspector_position ?? "");
    formData.append("inspected_at", values.inspected_at);
    formData.append("work_package_id", values.work_package_id);
    formData.append("work_area_id", values.work_area_id);
    formData.append("description", values.description);
    formData.append("follow_up", values.follow_up ?? "");

    photos.forEach((file, index) => {
        formData.append(`photos[${index}]`, file);
    });
    (values.captions ?? []).forEach((caption, index) => {
        formData.append(`captions[${index}]`, caption ?? "");
    });

    return formData;
}
