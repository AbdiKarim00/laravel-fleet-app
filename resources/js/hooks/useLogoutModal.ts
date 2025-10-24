import { useState, useCallback } from 'react';

export const useLogoutModal = () => {
  const [isOpen, setIsOpen] = useState(false);

  const openModal = useCallback(() => {
    setIsOpen(true);
  }, []);

  const closeModal = useCallback(() => {
    setIsOpen(false);
  }, []);

  const handleLogoutClick = useCallback((e?: React.MouseEvent) => {
    if (e) {
      e.preventDefault();
      e.stopPropagation();
    }
    openModal();
  }, [openModal]);

  return {
    isOpen,
    openModal,
    closeModal,
    handleLogoutClick,
  };
};