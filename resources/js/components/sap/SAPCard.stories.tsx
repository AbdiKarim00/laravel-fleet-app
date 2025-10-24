import React from 'react';
import { Meta, StoryObj } from '@storybook/react';
import { SAPCard } from './SAPCard';
import { Car, Settings, User } from 'lucide-react';

const meta: Meta<typeof SAPCard> = {
  title: 'SAP Components/SAPCard',
  component: SAPCard,
  parameters: {
    layout: 'centered',
  },
  tags: ['autodocs'],
};

export default meta;
type Story = StoryObj<typeof SAPCard>;

export const Basic: Story = {
  args: {
    children: (
      <div>
        <p>This is the content of the card.</p>
        <p>Cards are used to group related information.</p>
      </div>
    ),
  },
};

export const WithTitle: Story = {
  args: {
    title: 'Card Title',
    children: (
      <div>
        <p>This card has a title.</p>
        <p>Titles help users understand the content at a glance.</p>
      </div>
    ),
  },
};

export const WithSubtitle: Story = {
  args: {
    title: 'Card Title',
    subtitle: 'This is a subtitle providing additional context',
    children: (
      <div>
        <p>This card has both a title and subtitle.</p>
        <p>Subtitles provide additional context about the card content.</p>
      </div>
    ),
  },
};

export const WithIcon: Story = {
  args: {
    title: 'Vehicle Information',
    subtitle: 'Details about the selected vehicle',
    icon: <Car size={20} />,
    children: (
      <div>
        <p>Registration: ABC-123</p>
        <p>Make: Toyota</p>
        <p>Model: Camry</p>
        <p>Year: 2020</p>
      </div>
    ),
  },
};

export const WithActions: Story = {
  args: {
    title: 'Settings',
    icon: <Settings size={20} />,
    actions: (
      <div className="flex gap-2">
        <button className="sap-btn sap-btn-secondary sap-btn-sm">Edit</button>
        <button className="sap-btn sap-btn-primary sap-btn-sm">Save</button>
      </div>
    ),
    children: (
      <div>
        <p>System settings can be configured here.</p>
        <p>Changes take effect immediately after saving.</p>
      </div>
    ),
  },
};

export const Clickable: Story = {
  args: {
    title: 'User Profile',
    icon: <User size={20} />,
    children: (
      <div>
        <p>Name: John Smith</p>
        <p>Email: john.smith@example.com</p>
        <p>Role: Fleet Manager</p>
      </div>
    ),
    onClick: () => alert('Card clicked!'),
  },
};