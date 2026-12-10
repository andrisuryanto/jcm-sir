import { EditorContent, useEditor } from "@tiptap/react";
import StarterKit from "@tiptap/starter-kit";
import Heading from "@tiptap/extension-heading";
import { BulletList, ListItem, OrderedList } from "@tiptap/extension-list";
import Link from "@tiptap/extension-link";
import TextAlign from "@tiptap/extension-text-align";
import Underline from "@tiptap/extension-underline";
import {
    AlignCenter,
    AlignJustify,
    AlignLeft,
    AlignRight,
    Bold,
    Heading1,
    Heading2,
    Italic,
    Link as LinkIcon,
    List,
    ListOrdered,
    Underline as UnderlineIcon,
} from "lucide-react";
import { useEffect } from "react";

import { cn } from "@/lib/utils";

// ── Tipe ──────────────────────────────────────────────────────────────────────

export interface RichTextEditorProps {
    value: string;
    onChange: (html: string) => void;
    placeholder?: string;
    invalid?: boolean;
    disabled?: boolean;
    minHeight?: number;
    className?: string;
}

// ── Tombol toolbar ────────────────────────────────────────────────────────────

function ToolbarButton({
    onClick,
    active,
    title,
    children,
}: {
    onClick: () => void;
    active: boolean;
    title: string;
    children: React.ReactNode;
}) {
    return (
        <button
            type="button"
            title={title}
            onClick={onClick}
            className={cn(
                "flex size-7 items-center justify-center rounded-md text-sm transition-colors",
                active
                    ? "bg-primary/15 text-primary"
                    : "text-foreground/70 hover:bg-muted hover:text-foreground",
            )}
        >
            {children}
        </button>
    );
}

function Divider() {
    return <div className="mx-1 h-5 w-px bg-border" aria-hidden />;
}

// ── Komponen utama ────────────────────────────────────────────────────────────

export function RichTextEditor({
    value,
    onChange,
    placeholder = "Tulis sesuatu…",
    invalid,
    disabled,
    minHeight = 160,
    className,
}: RichTextEditorProps) {
    const editor = useEditor({
        extensions: [
            StarterKit.configure({
                heading: false,
                bulletList: false,
                orderedList: false,
                listItem: false,
            }),
            Heading.configure({ levels: [1, 2] }),
            BulletList.configure({
                HTMLAttributes: { class: "list-disc pl-5" },
            }),
            OrderedList.configure({
                HTMLAttributes: { class: "list-decimal pl-5" },
            }),
            ListItem,
            Link.configure({
                openOnClick: false,
                HTMLAttributes: { target: "_blank", rel: "noopener noreferrer" },
            }),
            Underline,
            TextAlign.configure({
                types: ["heading", "paragraph"],
                alignments: ["left", "center", "right", "justify"],
            }),
        ],
        content: value,
        editable: !disabled,
        editorProps: {
            attributes: {
                class: cn(
                    "prose prose-sm max-w-none focus:outline-none px-3 py-3",
                    "text-foreground [&_a]:text-primary [&_a]:underline",
                    "[&_h1]:text-xl [&_h1]:font-bold [&_h2]:text-lg [&_h2]:font-semibold",
                ),
                style: `min-height: ${minHeight}px`,
                "data-placeholder": placeholder,
            },
        },
        onUpdate: ({ editor }) => {
            const html = editor.getHTML();
            // Kirim string kosong saat konten hanya tag paragraf kosong
            onChange(html === "<p></p>" ? "" : html);
        },
    });

    // Sync value dari luar (mis. reset form)
    useEffect(() => {
        if (!editor) return;
        const current = editor.getHTML();
        const normalized = current === "<p></p>" ? "" : current;
        if (normalized !== value) {
            editor.commands.setContent(value || "", { emitUpdate: false });
        }
    }, [value, editor]);

    // Sync editable saat disabled berubah
    useEffect(() => {
        editor?.setEditable(!disabled);
    }, [disabled, editor]);

    if (!editor) return null;

    return (
        <div
            className={cn(
                "overflow-hidden rounded-xl border bg-background transition-colors",
                invalid
                    ? "border-destructive ring-3 ring-destructive/20 dark:border-destructive/50"
                    : "border-input focus-within:border-ring focus-within:ring-3 focus-within:ring-ring/20",
                disabled && "cursor-not-allowed opacity-60",
                className,
            )}
        >
            {/* ── Toolbar ── */}
            <div className="flex flex-wrap items-center gap-0.5 border-b bg-muted/40 px-2 py-1.5">
                {/* Format teks */}
                <div className="flex items-center gap-0.5">
                    <ToolbarButton
                        title="Tebal (Bold)"
                        active={editor.isActive("bold")}
                        onClick={() => editor.chain().focus().toggleBold().run()}
                    >
                        <Bold className="size-3.5" />
                    </ToolbarButton>
                    <ToolbarButton
                        title="Miring (Italic)"
                        active={editor.isActive("italic")}
                        onClick={() => editor.chain().focus().toggleItalic().run()}
                    >
                        <Italic className="size-3.5" />
                    </ToolbarButton>
                    <ToolbarButton
                        title="Garis bawah (Underline)"
                        active={editor.isActive("underline")}
                        onClick={() => editor.chain().focus().toggleUnderline().run()}
                    >
                        <UnderlineIcon className="size-3.5" />
                    </ToolbarButton>
                </div>

                <Divider />

                {/* Heading */}
                <div className="flex items-center gap-0.5">
                    <ToolbarButton
                        title="Judul 1"
                        active={editor.isActive("heading", { level: 1 })}
                        onClick={() => editor.chain().focus().toggleHeading({ level: 1 }).run()}
                    >
                        <Heading1 className="size-3.5" />
                    </ToolbarButton>
                    <ToolbarButton
                        title="Judul 2"
                        active={editor.isActive("heading", { level: 2 })}
                        onClick={() => editor.chain().focus().toggleHeading({ level: 2 }).run()}
                    >
                        <Heading2 className="size-3.5" />
                    </ToolbarButton>
                </div>

                <Divider />

                {/* List */}
                <div className="flex items-center gap-0.5">
                    <ToolbarButton
                        title="Daftar tidak berurutan"
                        active={editor.isActive("bulletList")}
                        onClick={() => editor.chain().focus().toggleBulletList().run()}
                    >
                        <List className="size-3.5" />
                    </ToolbarButton>
                    <ToolbarButton
                        title="Daftar berurutan"
                        active={editor.isActive("orderedList")}
                        onClick={() => editor.chain().focus().toggleOrderedList().run()}
                    >
                        <ListOrdered className="size-3.5" />
                    </ToolbarButton>
                </div>

                <Divider />

                {/* Alignment */}
                <div className="flex items-center gap-0.5">
                    <ToolbarButton
                        title="Rata kiri"
                        active={editor.isActive({ textAlign: "left" })}
                        onClick={() => editor.chain().focus().setTextAlign("left").run()}
                    >
                        <AlignLeft className="size-3.5" />
                    </ToolbarButton>
                    <ToolbarButton
                        title="Rata tengah"
                        active={editor.isActive({ textAlign: "center" })}
                        onClick={() => editor.chain().focus().setTextAlign("center").run()}
                    >
                        <AlignCenter className="size-3.5" />
                    </ToolbarButton>
                    <ToolbarButton
                        title="Rata kanan"
                        active={editor.isActive({ textAlign: "right" })}
                        onClick={() => editor.chain().focus().setTextAlign("right").run()}
                    >
                        <AlignRight className="size-3.5" />
                    </ToolbarButton>
                    <ToolbarButton
                        title="Rata penuh"
                        active={editor.isActive({ textAlign: "justify" })}
                        onClick={() => editor.chain().focus().setTextAlign("justify").run()}
                    >
                        <AlignJustify className="size-3.5" />
                    </ToolbarButton>
                </div>

                <Divider />

                {/* Link */}
                <ToolbarButton
                    title="Sisipkan tautan"
                    active={editor.isActive("link")}
                    onClick={() => {
                        const prev = editor.getAttributes("link").href ?? "";
                        const url = window.prompt("URL tautan:", prev);
                        if (url === null) return; // dibatalkan
                        url.trim()
                            ? editor.chain().focus().setLink({ href: url.trim() }).run()
                            : editor.chain().focus().unsetLink().run();
                    }}
                >
                    <LinkIcon className="size-3.5" />
                </ToolbarButton>
            </div>

            {/* ── Area konten ── */}
            <EditorContent editor={editor} />
        </div>
    );
}
