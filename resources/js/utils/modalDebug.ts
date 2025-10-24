/**
 * Modal debugging utilities
 */

export interface ModalDebugInfo {
  viewport: { width: number; height: number };
  scroll: { x: number; y: number };
  bodyOverflow: string;
  highestZIndex: number;
  modalElements: HTMLElement[];
  overlayElements: HTMLElement[];
}

/**
 * Get comprehensive debug information about modals and z-index
 */
export function getModalDebugInfo(): ModalDebugInfo {
  const viewport = {
    width: window.innerWidth,
    height: window.innerHeight
  };

  const scroll = {
    x: window.scrollX,
    y: window.scrollY
  };

  const bodyOverflow = window.getComputedStyle(document.body).overflow;

  // Find all elements with high z-index
  const allElements = Array.from(document.querySelectorAll('*')) as HTMLElement[];
  const elementsWithZIndex = allElements.filter(el => {
    const zIndex = window.getComputedStyle(el).zIndex;
    return zIndex !== 'auto' && parseInt(zIndex) > 0;
  });

  const highestZIndex = Math.max(
    ...elementsWithZIndex.map(el => parseInt(window.getComputedStyle(el).zIndex)),
    0
  );

  // Find modal-like elements
  const modalElements = allElements.filter(el => 
    el.classList.contains('modal') ||
    el.classList.contains('sap-modal') ||
    el.getAttribute('role') === 'dialog' ||
    el.tagName.toLowerCase().includes('modal')
  );

  // Find overlay elements
  const overlayElements = allElements.filter(el =>
    el.classList.contains('overlay') ||
    el.classList.contains('backdrop') ||
    el.style.position === 'fixed' && 
    el.style.top === '0px' && 
    el.style.left === '0px'
  );

  return {
    viewport,
    scroll,
    bodyOverflow,
    highestZIndex,
    modalElements,
    overlayElements
  };
}

/**
 * Log modal debug information to console
 */
export function logModalDebugInfo(): void {
  const info = getModalDebugInfo();
  
  console.group('🔍 Modal Debug Information');
  console.log('Viewport:', info.viewport);
  console.log('Scroll Position:', info.scroll);
  console.log('Body Overflow:', info.bodyOverflow);
  console.log('Highest Z-Index:', info.highestZIndex);
  console.log('Modal Elements:', info.modalElements);
  console.log('Overlay Elements:', info.overlayElements);
  
  if (info.modalElements.length > 0) {
    console.group('Modal Element Details:');
    info.modalElements.forEach((el, index) => {
      const styles = window.getComputedStyle(el);
      console.log(`Modal ${index + 1}:`, {
        element: el,
        display: styles.display,
        visibility: styles.visibility,
        opacity: styles.opacity,
        zIndex: styles.zIndex,
        position: styles.position,
        top: styles.top,
        left: styles.left,
        width: styles.width,
        height: styles.height
      });
    });
    console.groupEnd();
  }
  
  console.groupEnd();
}

/**
 * Create a test modal with guaranteed visibility
 */
export function createTestModal(content: string = 'Test Modal'): HTMLElement {
  const overlay = document.createElement('div');
  overlay.style.cssText = `
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: rgba(0, 0, 0, 0.8);
    z-index: 999999;
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: system-ui, -apple-system, sans-serif;
  `;

  const modal = document.createElement('div');
  modal.style.cssText = `
    background: white;
    padding: 2rem;
    border-radius: 8px;
    max-width: 500px;
    width: 90%;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
  `;

  modal.innerHTML = `
    <h2 style="margin: 0 0 1rem 0; color: #059669;">✅ Test Modal Working</h2>
    <p style="margin: 0 0 1.5rem 0; color: #374151;">${content}</p>
    <button id="close-test-modal" style="
      padding: 0.5rem 1rem;
      background: #059669;
      color: white;
      border: none;
      border-radius: 4px;
      cursor: pointer;
    ">Close</button>
  `;

  overlay.appendChild(modal);
  document.body.appendChild(overlay);

  // Close functionality
  const closeBtn = modal.querySelector('#close-test-modal');
  const closeModal = () => {
    document.body.removeChild(overlay);
  };

  closeBtn?.addEventListener('click', closeModal);
  overlay.addEventListener('click', (e) => {
    if (e.target === overlay) closeModal();
  });

  return overlay;
}

/**
 * Test if modals can be rendered properly
 */
export function testModalRendering(): void {
  console.log('🧪 Testing modal rendering...');
  
  // Log current state
  logModalDebugInfo();
  
  // Create test modal
  const testModal = createTestModal(`
    Current Z-Index: 999999<br>
    Viewport: ${window.innerWidth}x${window.innerHeight}<br>
    Scroll: ${window.scrollX}, ${window.scrollY}<br>
    Time: ${new Date().toLocaleTimeString()}
  `);
  
  console.log('✅ Test modal created:', testModal);
}