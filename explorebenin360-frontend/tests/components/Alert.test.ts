import { describe, it, expect, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import Alert from '@/components/ui/Alert.vue'

describe('Alert Component', () => {
  it('renders error type correctly', () => {
    const wrapper = mount(Alert, {
      props: { 
        type: 'error',
        dismissible: false
      },
      slots: { 
        default: 'Error message test' 
      }
    })
    
    expect(wrapper.text()).toBe('Error message test')
    expect(wrapper.classes()).toContain('bg-red-500/10')
    expect(wrapper.classes()).toContain('border-red-500')
    // Check if icon element exists (might be an SVG or component)
    const hasIcon = wrapper.find('[data-testid="alert-icon"]').exists() || wrapper.find('svg').exists()
    expect(hasIcon).toBe(true)
  })

  it('renders success type correctly', () => {
    const wrapper = mount(Alert, {
      props: { 
        type: 'success',
        dismissible: false
      },
      slots: { 
        default: 'Success message test' 
      }
    })
    
    expect(wrapper.text()).toBe('Success message test')
    expect(wrapper.classes()).toContain('bg-green-500/10')
    expect(wrapper.classes()).toContain('border-green-500')
  })

  it('renders warning type correctly', () => {
    const wrapper = mount(Alert, {
      props: { 
        type: 'warning',
        dismissible: false
      },
      slots: { 
        default: 'Warning message test' 
      }
    })
    
    expect(wrapper.text()).toBe('Warning message test')
    expect(wrapper.classes()).toContain('bg-amber-500/10')
    expect(wrapper.classes()).toContain('border-amber-500')
  })

  it('renders info type correctly', () => {
    const wrapper = mount(Alert, {
      props: { 
        type: 'info',
        dismissible: false
      },
      slots: { 
        default: 'Info message test' 
      }
    })
    
    expect(wrapper.text()).toBe('Info message test')
    expect(wrapper.classes()).toContain('bg-blue-500/10')
    expect(wrapper.classes()).toContain('border-blue-500')
  })

  it('shows dismiss button when dismissible is true', () => {
    const wrapper = mount(Alert, {
      props: { 
        type: 'error',
        dismissible: true
      },
      slots: { 
        default: 'Dismissible message' 
      }
    })
    
    expect(wrapper.find('[data-testid="alert-dismiss"]').exists()).toBe(true)
  })

  it('hides dismiss button when dismissible is false', () => {
    const wrapper = mount(Alert, {
      props: { 
        type: 'error',
        dismissible: false
      },
      slots: { 
        default: 'Non-dismissible message' 
      }
    })
    
    expect(wrapper.find('[data-testid="alert-dismiss"]').exists()).toBe(false)
  })

  it('emits dismiss event when dismiss button is clicked', async () => {
    const wrapper = mount(Alert, {
      props: { 
        type: 'error',
        dismissible: true
      },
      slots: { 
        default: 'Dismissible message' 
      }
    })
    
    await wrapper.find('[data-testid="alert-dismiss"]').trigger('click')
    
    expect(wrapper.emitted('dismiss')).toBeTruthy()
    expect(wrapper.emitted('dismiss')).toHaveLength(1)
  })

  it('applies correct icon for each type', () => {
    const types = ['error', 'success', 'warning', 'info']
    
    types.forEach((type) => {
      const wrapper = mount(Alert, {
        props: { 
          type,
          dismissible: false
        },
        slots: { 
          default: `Message ${type}` 
        }
      })
      
      const icon = wrapper.find('[data-testid="alert-icon"]')
      if (icon.exists()) {
        expect(icon.exists()).toBe(true)
      } else {
        // Fallback to check for SVG if data-testid not found
        expect(wrapper.find('svg').exists()).toBe(true)
      }
    })
  })

  it('handles empty content gracefully', () => {
    const wrapper = mount(Alert, {
      props: { 
        type: 'info',
        dismissible: false
      }
    })
    
    expect(wrapper.text()).toBe('')
    expect(wrapper.classes()).toContain('bg-blue-500/10')
  })

  it('applies custom classes correctly', () => {
    const wrapper = mount(Alert, {
      props: { 
        type: 'error',
        dismissible: false,
        class: 'custom-test-class'
      },
      slots: { 
        default: 'Test message' 
      }
    })
    
    expect(wrapper.classes()).toContain('custom-test-class')
    expect(wrapper.classes()).toContain('bg-red-500/10')
  })
})