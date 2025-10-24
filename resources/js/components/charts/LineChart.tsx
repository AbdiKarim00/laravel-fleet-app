import React, { useState } from 'react';

interface LineChartProps {
  data: number[];
  width?: number;
  height?: number;
  color?: string;
  label: string;
  onClick?: () => void;
}

const LineChart: React.FC<LineChartProps> = ({ 
  data, 
  width = 300, 
  height = 120, 
  color = 'var(--auth-primary)',
  label,
  onClick
}) => {
  const [hoveredPoint, setHoveredPoint] = useState<number | null>(null);
  
  // Handle edge cases and filter out invalid data
  const safeData = data.filter(d => !isNaN(d) && isFinite(d));
  if (safeData.length === 0) {
    return (
      <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center' }}>
        <div style={{
          fontSize: 'var(--sap-font-body)',
          fontWeight: 'var(--auth-font-semibold)',
          color: 'var(--auth-gray-900)',
          marginBottom: 'var(--sap-space-sm)'
        }}>
          {label}
        </div>
        <div style={{
          width: width,
          height: height,
          display: 'flex',
          alignItems: 'center',
          justifyContent: 'center',
          backgroundColor: 'var(--sap-background-2)',
          borderRadius: 'var(--sap-border-radius)',
          color: 'var(--auth-gray-600)',
          fontSize: 'var(--sap-font-body)',
          cursor: onClick ? 'pointer' : 'default'
        }}
        onClick={onClick}
        >
          No data available
        </div>
      </div>
    );
  }
  
  const max = Math.max(...safeData);
  const min = Math.min(...safeData);
  const range = max - min || 1;
  
  const points = safeData.map((value, index) => {
    const x = (index / (safeData.length - 1)) * (width - 40) + 20;
    const y = height - 20 - ((value - min) / range) * (height - 40);
    return { x, y, value };
  });

  const pathData = points.map((point, index) => 
    `${index === 0 ? 'M' : 'L'} ${point.x} ${point.y}`
  ).join(' ');

  return (
    <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center' }}>
      <div style={{
        fontSize: 'var(--sap-font-body)',
        fontWeight: 'var(--auth-font-semibold)',
        color: 'var(--auth-gray-900)',
        marginBottom: 'var(--sap-space-sm)'
      }}>
        {label}
      </div>
      <svg 
        width={width} 
        height={height} 
        style={{ 
          overflow: 'visible', 
          backgroundColor: 'white', 
          borderRadius: 'var(--sap-border-radius)',
          cursor: onClick ? 'pointer' : 'default'
        }}
        onClick={onClick}
      >
        <defs>
          <pattern id="grid" width="40" height="20" patternUnits="userSpaceOnUse">
            <path d="M 40 0 L 0 0 0 20" fill="none" stroke="var(--sap-border-color)" strokeWidth="0.5" opacity="0.2"/>
          </pattern>
        </defs>
        <rect width={width} height={height} fill="white" />
        <rect width={width} height={height} fill="url(#grid)" />
        
        <path
          d={`${pathData} L ${points[points.length - 1].x} ${height - 20} L 20 ${height - 20} Z`}
          fill={color}
          fillOpacity="0.1"
        />
        
        <path
          d={pathData}
          fill="none"
          stroke={color}
          strokeWidth="3"
          strokeLinecap="round"
          strokeLinejoin="round"
        />
        
        {points.map((point, index) => (
          <circle
            key={index}
            cx={point.x}
            cy={point.y}
            r={hoveredPoint === index ? 6 : 4}
            fill={color}
            stroke="white"
            strokeWidth="2"
            style={{ cursor: 'pointer', transition: 'r 0.2s ease' }}
            onMouseEnter={() => setHoveredPoint(index)}
            onMouseLeave={() => setHoveredPoint(null)}
          />
        ))}
        
        {hoveredPoint !== null && (
          <g>
            <rect
              x={points[hoveredPoint].x - 20}
              y={points[hoveredPoint].y - 35}
              width="40"
              height="25"
              fill="var(--auth-gray-900)"
              rx="4"
              opacity="0.9"
            />
            <text
              x={points[hoveredPoint].x}
              y={points[hoveredPoint].y - 18}
              textAnchor="middle"
              fill="white"
              fontSize="12"
              fontWeight="bold"
            >
              {points[hoveredPoint].value}
            </text>
          </g>
        )}
      </svg>
    </div>
  );
};

export default LineChart;