// ODF-only browser entry for officeParser: ODT / ODS / ODP -> standalone HTML.
// Exposed as window.OdfViewer by build.mjs.
import { Buffer } from 'buffer';
import { OfficeParser } from 'officeparser-dist/OfficeParser.js';

export async function toHtml(arrayBuffer, fileType) {
    const ast = await OfficeParser.parseOffice(Buffer.from(arrayBuffer), {
        fileType,
        extractAttachments: true,
        ocr: false,
        allowRemoteAssets: false,
    });
    const result = await ast.to('html', {
        includeFormatting: true,
        htmlConfig: { chartJsSrc: '' },
    });
    return { html: result.value, messages: result.messages || [] };
}
