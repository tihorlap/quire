import StarterKit from '@tiptap/starter-kit';

/** The one list of what a document may contain. The editor and the file import both use it. */
export const extensions = [StarterKit.configure({ heading: { levels: [1, 2, 3] }, link: false })];
