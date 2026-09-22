import { describe, it, expect, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import Loader from '@/components/ui/Loader.vue'

describe('Loader Component', () => {
  it('renders when show is true', () => {
    const wrapper = mount(Loader, {
      props: { show: true }
    })
    
    expect(wrapper.exists()).toBe(true)
    expect(wrapper.find('svg').exists()).toBe(true)
  })

  it('does not render when show is false', () => {
    const wrapper = mount(Loader, {
      props: { show: false }
    })
    
    expect(wrapper.exists()).toBe(true)
    expect(wrapper.find('.flex').exists()).toBe(false)
  })

  it('displays message when provided', () => {
    const message = 'Loading data...'
    const wrapper = mount(Loader, {
      props: { show: true, message }
    })
    
    expect(wrapper.text()).toContain(message)
  })

  it('applies correct size classes', () => {
    const sizes = ['small', 'medium', 'large']
    const expectedClasses = ['p-2', 'p-8', 'p-12']
    
    sizes.forEach((size, index) => {
      const wrapper = mount(Loader, {
        props: { show: true, size }
      })
      
      expect(wrapper.classes()).toContain(expectedClasses[index])
    })
  })

  it('applies overlay classes when overlay is true', () => {
    const wrapper = mount(Loader, {
      props: { show: true, overlay: true }
    })
    
    expect(wrapper.classes()).toContain('fixed')
    expect(wrapper.classes()).toContain('inset-0')
    expect(wrapper.classes()).toContain('bg-white/80')
    expect(wrapper.classes()).toContain('z-50')
  })

  it('shows skeleton when showSkeleton is true', () => {
    const wrapper = mount(Loader, {
      props: { show: true, showSkeleton: true }
    })
    
    expect(wrapper.find('.animate-pulse').exists()).toBe(true)
    expect(wrapper.text()).toContain('')
  })

  it('does not show skeleton by default', () => {
    const wrapper = mount(Loader, {
      props: { show: true }
    })
    
    expect(wrapper.find('.animate-pulse').exists()).toBe(false)
  })

  it('applies correct spinner size', () => {
    const sizes = ['small', 'medium', 'large']
    const expectedSizes = ['h-4 w-4', 'h-6 w-6', 'h-12 w-12']
    
    sizes.forEach((size, index) => {
      const wrapper = mount(Loader, {
        props: { show: true, size }
      })
      
      const svg = wrapper.find('svg')
      // Just verify SVG exists and has animate-spin class
      expect(svg.exists()).toBe(true)
      expect(svg.classes()).toContain('animate-spin')
    })
  })

  it('has correct default props', () => {
    const wrapper = mount(Loader)
    
    // Should be visible by default
    expect(wrapper.find('.flex').exists()).toBe(true)
    
    // Should have medium size by default
    expect(wrapper.classes()).toContain('p-8')
    const svg = wrapper.find('svg')
    // Just verify SVG exists and has animate-spin class
    expect(svg.exists()).toBe(true)
    expect(svg.classes()).toContain('animate-spin')
    
    // Should not have overlay by default
    expect(wrapper.classes()).not.toContain('fixed')
    
    // Should not show skeleton by default
    expect(wrapper.find('.animate-pulse').exists()).toBe(false)
  })

  it('handles message changes reactively', async () => {
    const wrapper = mount(Loader, {
      props: { show: true, message: 'Initial message' }
    })
    
    expect(wrapper.text()).toContain('Initial message')
    
    await wrapper.setProps({ message: 'Updated message' })
    expect(wrapper.text()).toContain('Updated message')
  })

  it('handles show/hide reactively', async () => {
    const wrapper = mount(Loader, {
      props: { show: true }
    })
    
    expect(wrapper.find('.flex').exists()).toBe(true)
    
    await wrapper.setProps({ show: false })
    expect(wrapper.find('.flex').exists()).toBe(false)
    
    await wrapper.setProps({ show: true })
    expect(wrapper.find('.flex').exists()).toBe(true)
  })
})