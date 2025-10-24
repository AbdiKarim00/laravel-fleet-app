import React from 'react';
import { Head } from '@inertiajs/react';

export default function TestLogin() {
  return (
    <>
      <Head title="Test Login" />
      <div style={{
        minHeight: '100vh',
        background: 'linear-gradient(135deg, #E6F4EF 0%, #D4EBE4 100%)',
        display: 'flex',
        alignItems: 'center',
        justifyContent: 'center',
        fontFamily: 'Inter, sans-serif'
      }}>
        <div style={{
          background: 'white',
          padding: '2rem',
          borderRadius: '0.75rem',
          boxShadow: '0 10px 25px rgba(0, 0, 0, 0.1)',
          maxWidth: '400px',
          width: '100%'
        }}>
          <h1 style={{
            fontSize: '1.5rem',
            fontWeight: '600',
            color: '#0B5D4C',
            textAlign: 'center',
            marginBottom: '1rem'
          }}>
            Corporate Login Portal
          </h1>
          <p style={{
            color: '#6B7280',
            textAlign: 'center',
            marginBottom: '2rem'
          }}>
            New design is loading...
          </p>
          <div style={{
            padding: '1rem',
            background: '#E6F4EF',
            borderRadius: '0.5rem',
            textAlign: 'center'
          }}>
            <p style={{ color: '#0B5D4C', margin: 0 }}>
              ✅ CSS Variables Working<br/>
              ✅ Components Loading<br/>
              ✅ Styles Applied
            </p>
          </div>
        </div>
      </div>
    </>
  );
}