// Editor teks kaya panel admin (TipTap), pengganti RichEditor Filament. Isinya tetap HTML (<p>, <h2>, <ul>, ...) sehingga
// konten lama dari Filament terbuka apa adanya dan halaman publik tidak perlu diubah. Dimuat terpisah (import dinamis)
// hanya di halaman yang punya editor.
import { Editor } from "@tiptap/core";
import StarterKit from "@tiptap/starter-kit";
import Image from "@tiptap/extension-image";
import { Placeholder } from "@tiptap/extensions";

export function buatEditor(elemen, { konten = "", placeholder = "", gambar = false, saatUbah, saatKeadaan }) {
  const editor = new Editor({
    element: elemen,
    content: konten || "",
    extensions: [
      StarterKit.configure({
        heading: { levels: [2, 3] },
        link: { openOnClick: false, autolink: true, defaultProtocol: "https" },
      }),
      Placeholder.configure({ placeholder }),
      ...(gambar ? [Image.configure({ inline: false })] : []),
    ],
    editorProps: {
      attributes: { "aria-multiline": "true", role: "textbox" },
    },
    onUpdate: ({ editor }) => saatUbah(editor.isEmpty ? "" : editor.getHTML()),
    onTransaction: ({ editor }) => saatKeadaan(keadaan(editor)),
  });

  saatKeadaan(keadaan(editor));

  return editor;
}

function keadaan(editor) {
  return {
    bold: editor.isActive("bold"),
    italic: editor.isActive("italic"),
    underline: editor.isActive("underline"),
    strike: editor.isActive("strike"),
    h2: editor.isActive("heading", { level: 2 }),
    h3: editor.isActive("heading", { level: 3 }),
    bulletList: editor.isActive("bulletList"),
    orderedList: editor.isActive("orderedList"),
    blockquote: editor.isActive("blockquote"),
    codeBlock: editor.isActive("codeBlock"),
    link: editor.isActive("link"),
    undo: editor.can().undo(),
    redo: editor.can().redo(),
  };
}
