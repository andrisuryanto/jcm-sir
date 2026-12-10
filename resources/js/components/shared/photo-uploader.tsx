import { Camera, ImagePlus, X } from "lucide-react";
import { useEffect, useMemo, useRef } from "react";

import { cn } from "@/lib/utils";

interface PhotoUploaderProps {
    value: File[];
    onChange: (files: File[]) => void;
    captions: string[];
    onCaptionsChange: (captions: string[]) => void;
    error?: string;
    maxPhotos?: number;
}

/**
 * Kompresi gambar sisi klien via Canvas.
 * Target: sisi terpanjang ≤ 1280px, kualitas JPEG 0.80.
 * Hasil akhir hampir selalu < 500 KB — jauh di bawah limit 10 MB per file.
 */
async function compressImage(file: File): Promise<File> {
    const MAX_SIDE = 1280;
    const QUALITY = 0.8;

    return new Promise((resolve) => {
        const img = new Image();
        const url = URL.createObjectURL(file);

        img.onload = () => {
            URL.revokeObjectURL(url);

            const { width, height } = img;
            const scale = Math.min(1, MAX_SIDE / Math.max(width, height));
            const w = Math.round(width * scale);
            const h = Math.round(height * scale);

            const canvas = document.createElement("canvas");
            canvas.width = w;
            canvas.height = h;
            canvas.getContext("2d")!.drawImage(img, 0, 0, w, h);

            canvas.toBlob(
                (blob) => {
                    if (!blob) {
                        resolve(file);
                        return;
                    }
                    const name = file.name.replace(/\.[^.]+$/, ".jpg");
                    resolve(
                        new File([blob], name, {
                            type: "image/jpeg",
                            lastModified: file.lastModified,
                        }),
                    );
                },
                "image/jpeg",
                QUALITY,
            );
        };

        img.onerror = () => {
            URL.revokeObjectURL(url);
            resolve(file);
        };
        img.src = url;
    });
}

/**
 * Deteksi perangkat mobile/tablet.
 * iPadOS 13+ melaporkan UA sebagai "Macintosh", jadi dicek lewat maxTouchPoints.
 */
function isMobileDevice(): boolean {
    if (typeof navigator === "undefined") return false;

    const uaMobile = /Android|iPhone|iPad|iPod|Mobile/i.test(
        navigator.userAgent,
    );
    const iPadOS =
        /Macintosh/i.test(navigator.userAgent) && navigator.maxTouchPoints > 1;

    return uaMobile || iPadOS;
}

export function PhotoUploader({
    value,
    onChange,
    captions,
    onCaptionsChange,
    error,
    maxPhotos = 5,
}: PhotoUploaderProps) {
    const cameraRef = useRef<HTMLInputElement>(null);
    const galleryRef = useRef<HTMLInputElement>(null);

    const remaining = maxPhotos - value.length;
    const canAdd = remaining > 0;
    const showCameraButton = useMemo(() => isMobileDevice(), []);

    // Object URL dibuat sekali per perubahan `value`, bukan tiap render,
    // lalu di-revoke saat value berubah / komponen unmount (cegah memory leak).
    const previews = useMemo(
        () => value.map((file) => URL.createObjectURL(file)),
        [value],
    );

    useEffect(() => {
        return () => previews.forEach((url) => URL.revokeObjectURL(url));
    }, [previews]);

    async function handleFiles(fileList: FileList | null) {
        if (!fileList) return;
        const toAdd = Array.from(fileList).slice(0, remaining);
        if (toAdd.length === 0) return;

        const compressed = await Promise.all(toAdd.map(compressImage));
        onChange([...value, ...compressed]);
        onCaptionsChange([...captions, ...compressed.map(() => "")]);
    }

    function removePhoto(index: number) {
        onChange(value.filter((_, i) => i !== index));
        onCaptionsChange(captions.filter((_, i) => i !== index));
    }

    function updateCaption(index: number, caption: string) {
        const next = [...captions];
        next[index] = caption;
        onCaptionsChange(next);
    }

    return (
        <div className="flex flex-col gap-3">
            {/* Grid preview */}
            {value.length > 0 && (
                <div className="grid grid-cols-3 gap-2 sm:grid-cols-4">
                    {value.map((file, i) => (
                        <div
                            key={`${file.name}-${file.lastModified}-${i}`}
                            className="group relative"
                        >
                            <img
                                src={previews[i]}
                                alt={`Foto ${i + 1}`}
                                className="aspect-square w-full rounded-lg object-cover"
                            />
                            <button
                                type="button"
                                onClick={() => removePhoto(i)}
                                className={cn(
                                    "absolute right-1 top-1 flex size-6 items-center justify-center",
                                    "rounded-full bg-black/60 text-white",
                                    "opacity-0 transition-opacity group-hover:opacity-100",
                                    "[@media(hover:none)]:opacity-100",
                                )}
                                aria-label={`Hapus foto ${i + 1}`}
                            >
                                <X className="size-3.5" aria-hidden />
                            </button>
                            <input
                                type="text"
                                value={captions[i] ?? ""}
                                onChange={(e) =>
                                    updateCaption(i, e.target.value)
                                }
                                placeholder="Keterangan…"
                                maxLength={200}
                                className={cn(
                                    "mt-1 w-full rounded-md border border-input bg-background px-2 py-1",
                                    "text-xs placeholder:text-muted-foreground",
                                    "focus:outline-none focus:ring-1 focus:ring-ring",
                                )}
                            />
                        </div>
                    ))}
                </div>
            )}

            {/* Tombol tambah foto — grid action buttons */}
            {canAdd && (
                <div className="grid grid-cols-2 gap-3">
                    {/* Kamera — hanya mobile/tablet */}
                    {showCameraButton && (
                        <button
                            type="button"
                            onClick={() => cameraRef.current?.click()}
                            className={cn(
                                "flex flex-col items-center justify-center gap-2 rounded-2xl",
                                "bg-input/50 px-4 py-4 text-sm font-medium text-foreground",
                                "transition-colors hover:bg-input/80 active:scale-95",
                                "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring",
                            )}
                        >
                            <span className="flex size-10 items-center justify-center rounded-full bg-background/90 shadow-sm">
                                <Camera
                                    className="size-5 text-primary"
                                    aria-hidden
                                />
                            </span>
                            <span className="leading-tight">Ambil Foto</span>
                        </button>
                    )}

                    {/* Galeri — selalu tampil */}
                    <button
                        type="button"
                        onClick={() => galleryRef.current?.click()}
                        className={cn(
                            "flex flex-col items-center justify-center gap-2 rounded-2xl",
                            "bg-input/50 px-4 py-4 text-sm font-medium text-foreground",
                            "transition-colors hover:bg-input/80 active:scale-95",
                            "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring",
                            // Jika kamera tidak tampil, buat tombol ini full-width span 2
                            !showCameraButton && "col-span-2",
                        )}
                    >
                        <span className="flex size-10 items-center justify-center rounded-full bg-background/80 shadow-sm">
                            <ImagePlus
                                className="size-5 text-primary"
                                aria-hidden
                            />
                        </span>
                        <span className="leading-tight">
                            {showCameraButton ? "Dari Galeri" : "Pilih Foto"}
                        </span>
                    </button>

                    {/*
                     * Input kamera — `capture` tanpa `multiple`:
                     * kalau multiple aktif, browser mobile mengabaikan capture.
                     */}
                    <input
                        ref={cameraRef}
                        type="file"
                        accept="image/*"
                        capture="environment"
                        className="hidden"
                        onChange={(e) => handleFiles(e.target.files)}
                        onClick={(e) => {
                            (e.target as HTMLInputElement).value = "";
                        }}
                    />

                    {/* Input galeri */}
                    <input
                        ref={galleryRef}
                        type="file"
                        accept="image/*"
                        multiple={remaining > 1}
                        className="hidden"
                        onChange={(e) => handleFiles(e.target.files)}
                        onClick={(e) => {
                            (e.target as HTMLInputElement).value = "";
                        }}
                    />
                </div>
            )}

            {/* Counter & error */}
            <div className="flex items-center justify-between">
                <span className="text-xs text-muted-foreground">
                    {value.length} / {maxPhotos} foto
                </span>
                {error && (
                    <span className="text-xs text-destructive">{error}</span>
                )}
            </div>
        </div>
    );
}
