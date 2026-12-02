import { getBlob, getCamel, sendCamel } from '@/services/api'

export const fetchLegalDocuments = () => getCamel('/legal-documents')
export const fetchLegalDocument = (slug) => getCamel(`/legal-documents/${slug}`)

export const updateLegalDocument = (slug, document) =>
  sendCamel('PUT', `/legal-documents/${slug}`, document)

export async function downloadLegalDocument(slug) {
  const response = await getBlob(`/legal-documents/${slug}/download`)
  const url = URL.createObjectURL(response)
  const link = document.createElement('a')
  link.href = url
  link.download = `${slug}.md`
  document.body.append(link)
  link.click()
  link.remove()
  window.setTimeout(() => URL.revokeObjectURL(url), 1000)
}

export function parseDocument(content = '') {
  const blocks = []
  let paragraph = []

  function flushParagraph() {
    if (paragraph.length) {
      blocks.push({ type: 'paragraph', segments: inlineSegments(paragraph.join(' ')) })
      paragraph = []
    }
  }

  for (const line of content.split(/\r?\n/)) {
    const heading = line.match(/^(#{1,3})\s+(.+)$/)
    if (heading) {
      flushParagraph()
      blocks.push({ type: 'heading', level: heading[1].length, text: heading[2] })
    } else if (/^\s*-\s+/.test(line)) {
      flushParagraph()
      const lastBlock = blocks.at(-1)
      const item = inlineSegments(line.replace(/^\s*-\s+/, ''))
      if (lastBlock?.type === 'list') lastBlock.items.push(item)
      else blocks.push({ type: 'list', items: [item] })
    } else if (!line.trim()) {
      flushParagraph()
    } else {
      paragraph.push(line.trim())
    }
  }

  flushParagraph()
  return blocks
}

function inlineSegments(text) {
  return text.split(/(\[[^\]]+\]\(mailto:[^)\s]+\)|\*\*[^*]+\*\*)/g).filter(Boolean).map((value) => {
    const link = value.match(/^\[([^\]]+)\]\((mailto:[^)\s]+)\)$/)
    if (link) return { text: link[1], href: link[2] }

    const bold = value.startsWith('**') && value.endsWith('**')
    return { text: bold ? value.slice(2, -2) : value, bold }
  })
}
