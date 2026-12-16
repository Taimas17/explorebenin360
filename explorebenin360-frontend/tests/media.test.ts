import { describe, it, expect } from 'vitest'
import { buildCloudinaryUrl, buildWidthSrcset } from '@/utils/media'

describe('media delivery', () => {
  const src = 'https://res.cloudinary.com/example/image/upload/v1/places/test.jpg'
  it('optimizes complete delivery URLs without a frontend cloud name', () => {
    expect(buildCloudinaryUrl(src, { width: 600, quality: 'auto', format: 'auto' }))
      .toBe('https://res.cloudinary.com/example/image/upload/w_600,q_auto,f_auto/v1/places/test.jpg')
    expect(buildWidthSrcset(src, 'cloudinary')).toContain('test.jpg 1600w')
  })
  it('preserves local URLs and other hosts', () => {
    for (const url of ['/storage/test.jpg', 'https://example.com/upload/test.jpg']) {
      expect(buildCloudinaryUrl(url, { width: 600 })).toBe(url)
    }
  })
})
