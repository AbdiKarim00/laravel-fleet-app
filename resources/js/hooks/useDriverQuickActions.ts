import { useState } from 'react';

type ActionType = 'emergency-contacts' | 'performance' | 'documents';

interface ModalState {
  isOpen: boolean;
  driverId: string | null;
  actionType: ActionType | null;
  title: string;
}

export function useDriverQuickActions() {
  const [modalState, setModalState] = useState<ModalState>({
    isOpen: false,
    driverId: null,
    actionType: null,
    title: ''
  });

  const openModal = (driverId: string, actionType: ActionType) => {
    const titles = {
      'emergency-contacts': 'Emergency Contacts',
      'performance': 'Performance Overview',
      'documents': 'Driver Documents'
    };

    setModalState({
      isOpen: true,
      driverId,
      actionType,
      title: titles[actionType]
    });
  };

  const closeModal = () => {
    setModalState({
      isOpen: false,
      driverId: null,
      actionType: null,
      title: ''
    });
  };

  return {
    modalState,
    openModal,
    closeModal
  };
}