import React from 'react';
import { Meta, StoryObj } from '@storybook/react';
import { SAPButton } from './SAPButton';
import { Plus, Check, X } from 'lucide-react';

const meta: Meta<typeof SAPButton> = {
  title: 'SAP Components/SAPButton',
  component: SAPButton,
  parameters: {
    layout: 'centered',
  },
  tags: ['autodocs'],
  argTypes: {
    variant: {
      control: { type: 'select' },
      options: ['primary', 'secondary', 'ghost', 'action'],
    },
    size: {
      control: { type: 'radio' },
      options: ['sm', 'md', 'lg'],
    },
    actionType: {
      control: { type: 'select' },
      options: ['approve', 'reject', 'implement', 'view', 'delete'],
    },
    loading: { control: 'boolean' },
    fullWidth: { control: 'boolean' },
    disabled: { control: 'boolean' },
  },
};

export default meta;
type Story = StoryObj<typeof SAPButton>;

export const Primary: Story = {
  args: {
    variant: 'primary',
    size: 'md',
    children: 'Primary Button',
  },
};

export const Secondary: Story = {
  args: {
    variant: 'secondary',
    size: 'md',
    children: 'Secondary Button',
  },
};

export const Ghost: Story = {
  args: {
    variant: 'ghost',
    size: 'md',
    children: 'Ghost Button',
  },
};

export const WithIcon: Story = {
  args: {
    variant: 'primary',
    size: 'md',
    children: 'Button with Icon',
    icon: <Plus size={16} />,
  },
};

export const Loading: Story = {
  args: {
    variant: 'primary',
    size: 'md',
    children: 'Loading Button',
    loading: true,
  },
};

export const Disabled: Story = {
  args: {
    variant: 'primary',
    size: 'md',
    children: 'Disabled Button',
    disabled: true,
  },
};

export const FullWidth: Story = {
  args: {
    variant: 'primary',
    size: 'md',
    children: 'Full Width Button',
    fullWidth: true,
  },
  parameters: {
    layout: 'padded',
  },
};

export const ActionApprove: Story = {
  args: {
    variant: 'action',
    actionType: 'approve',
    size: 'md',
    children: 'Approve',
    icon: <Check size={16} />,
  },
};

export const ActionReject: Story = {
  args: {
    variant: 'action',
    actionType: 'reject',
    size: 'md',
    children: 'Reject',
    icon: <X size={16} />,
  },
};