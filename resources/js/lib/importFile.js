import { generateJSON } from '@tiptap/core';
import { extensions } from './extensions';

export const ACCEPTED = '.txt,.md,.docx';
const MAX_BYTES = 5 * 1024 * 1024;

/** Turns a file into { title, content, notice }. Everything passes through the editor's own rules, so nothing unsupported gets in. */
export async function importFile(file) {
    const extension = file.name.split('.').pop().toLowerCase();

    if (!['txt', 'md', 'docx'].includes(extension)) {
        throw new Error('Choose a .txt, .md or .docx file.');
    }
    if (file.size > MAX_BYTES) {
        throw new Error('This file is larger than 5 MB.');
    }

    const title = file.name.replace(/\.[^.]+$/, '').trim().slice(0, 200) || 'Imported document';
    if (extension === 'txt') return { title, content: textToDocument(await file.text()), notice: '' };

    const html = extension === 'md' ? await markdownToHtml(await file.text()) : await wordToHtml(file);
    return { title, content: htmlToDocument(html), notice: noticeFor(html) };
}

/** Blank lines start a new paragraph. Single line breaks stay as they are. */
export function textToDocument(text) {
    const paragraphs = text.replace(/^\uFEFF/, '').replace(/\r\n?/g, '\n').split(/\n{2,}/).map((block) => {
        const lines = block.split('\n');
        const content = lines.flatMap((line, index) => [
            ...(index ? [{ type: 'hardBreak' }] : []),
            ...(line ? [{ type: 'text', text: line }] : []),
        ]);
        return content.length ? { type: 'paragraph', content } : { type: 'paragraph' };
    });

    return { type: 'doc', content: paragraphs };
}

export function htmlToDocument(html) {
    // Our editor has three heading sizes, so smaller ones become the smallest we have.
    const document = generateJSON(html.replace(/<(\/?)h[4-6](?=[\s>])/gi, '<$1h3'), extensions);
    return document.content?.length ? document : { type: 'doc', content: [{ type: 'paragraph' }] };
}

// Both converters load only when someone imports such a file.
async function markdownToHtml(markdown) {
    const { marked } = await import('marked');
    return marked.parse(markdown, { gfm: true });
}

async function wordToHtml(file) {
    const { default: mammoth } = await import('mammoth');

    try {
        // mammoth ignores underline unless it is asked for.
        return (await mammoth.convertToHtml({ arrayBuffer: await file.arrayBuffer() }, { styleMap: ['u => u'] })).value;
    } catch {
        throw new Error('This Word file could not be read. Save it again as .docx and retry.');
    }
}

function noticeFor(html) {
    const lost = [/<img\b/i.test(html) && 'Images were left out.', /<table\b/i.test(html) && 'Tables became plain text.'].filter(Boolean);
    return lost.join(' ');
}
