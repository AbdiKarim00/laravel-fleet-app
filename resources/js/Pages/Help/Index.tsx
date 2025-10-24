import React from 'react';
import { Head } from '@inertiajs/react';
import DashboardLayout from '../../layouts/DashboardLayout';
import { HelpCircle, Book, MessageSquare, Mail } from 'lucide-react';

export default function HelpIndex() {
  return (
    <DashboardLayout title="Help & Support">
      <Head title="Help & Support" />
      
      <div className="help-page">
        <div className="help-container">
          <div className="help-header">
            <HelpCircle size={48} className="help-icon" />
            <h1>Help & Support</h1>
            <p>Get help with using the Fleet Management System</p>
          </div>

          <div className="help-sections">
            <div className="help-section">
              <Book size={24} />
              <h3>Documentation</h3>
              <p>Comprehensive guides and tutorials</p>
              <button className="help-btn">View Documentation</button>
            </div>

            <div className="help-section">
              <MessageSquare size={24} />
              <h3>FAQ</h3>
              <p>Frequently asked questions and answers</p>
              <button className="help-btn">Browse FAQ</button>
            </div>

            <div className="help-section">
              <Mail size={24} />
              <h3>Contact Support</h3>
              <p>Get in touch with our support team</p>
              <button className="help-btn">Contact Us</button>
            </div>
          </div>
        </div>
      </div>
    </DashboardLayout>
  );
}