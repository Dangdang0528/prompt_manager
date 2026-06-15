export type DeviceType = 'pc' | 'tablet' | 'mobile'

const PC_THRESHOLD = 768
const TABLET_THRESHOLD = 1024

export function isPC(): boolean {
  if (typeof window !== 'undefined') {
    return window.innerWidth > PC_THRESHOLD
  }
  return false
}

export function isMobile(): boolean {
  if (typeof window !== 'undefined') {
    return window.innerWidth <= PC_THRESHOLD
  }
  return true
}

export function getDeviceType(): DeviceType {
  if (typeof window === 'undefined') {
    return 'mobile'
  }
  
  const width = window.innerWidth
  
  if (width > TABLET_THRESHOLD) {
    return 'pc'
  } else if (width > PC_THRESHOLD) {
    return 'tablet'
  } else {
    return 'mobile'
  }
}

export function getScreenSize(): { width: number; height: number } {
  if (typeof window !== 'undefined') {
    return {
      width: window.innerWidth,
      height: window.innerHeight,
    }
  }
  return { width: 0, height: 0 }
}

export function onResize(callback: (deviceType: DeviceType) => void): (() => void) {
  if (typeof window === 'undefined') {
    return () => {}
  }
  
  const handler = () => {
    callback(getDeviceType())
  }
  
  window.addEventListener('resize', handler)
  return () => window.removeEventListener('resize', handler)
}
