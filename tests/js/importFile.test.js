import { describe, expect, it } from 'vitest';
import { htmlToDocument, importFile, textToDocument } from '@/lib/importFile';

const file = (name, text) => new File([text], name);
const types = (document) => document.content.map((node) => node.type);

describe('importFile', () => {
    it('keeps Markdown headings, lists and formatting', async () => {
        const { title, content } = await importFile(file('Team notes.md', '# Plan\n\nShip **today**\n\n- one\n- two\n\n1. first'));

        expect(title).toBe('Team notes');
        expect(types(content)).toEqual(['heading', 'paragraph', 'bulletList', 'orderedList']);
        expect(content.content[1].content[1]).toMatchObject({ text: 'today', marks: [{ type: 'bold' }] });
    });

    it('drops scripts and says when images were left out', async () => {
        const { content, notice } = await importFile(file('a.md', 'Hi\n\n<script>alert(1)</script>\n\n![cat](cat.png)'));

        expect(JSON.stringify(content)).not.toMatch(/script|alert|cat\.png/);
        expect(notice).toBe('Images were left out.');
    });

    it('keeps paragraphs and line breaks from plain text', () => {
        const { content } = textToDocument('one\r\ntwo\r\n\r\nthree');

        expect(content).toHaveLength(2);
        expect(content[0].content.map((node) => node.type)).toEqual(['text', 'hardBreak', 'text']);
    });

    it('turns small headings into the smallest one we have', () => {
        expect(htmlToDocument('<h5>Deep</h5>').content[0]).toMatchObject({ type: 'heading', attrs: { level: 3 } });
    });

    it('opens an empty file as an empty document', async () => {
        expect((await importFile(file('empty.md', ''))).content.content).toHaveLength(1);
        expect((await importFile(file('empty.txt', ''))).content.content).toEqual([{ type: 'paragraph' }]);
    });

    it('refuses other file types and broken Word files', async () => {
        await expect(importFile(file('photo.png', 'x'))).rejects.toThrow('.txt, .md or .docx');
        await expect(importFile(file('broken.docx', 'not a zip'))).rejects.toThrow('could not be read');
    });
});
