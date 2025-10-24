import React, { useState } from 'react';

export interface DonutChartProps {
  value: number;
  max: number;
  size?: number;
  strokeWidth?: number;
  color?: string;
  backgroundColor?: string;
  label: string;
  centerText: string;
  onClick?: () => void;
  hasData?: boolean;
}

export const DonutChart: React.FC<DonutChartProps> = ({
  value,
  max,
  size = 120,
  strokeWidth = 12,
  color = 'var(--auth-primary)',
  backgroundColor = '#e5e7eb',
  label,
  centerText,
  onClick,
  hasData = true,
}) => {
  const [isHovered, setIsHovered] = useState(false);

  const safeValue = isNaN(value) ? 0 : Math.max(0, value);
  const safeMax = isNaN(max) || max <= 0 ? 1 : max;
  const percentage = Math.min((safeValue / safeMax) * 100, 100);

  const displayColor = hasData && safeValue > 0 ? color : '#9ca3af';
  const displayBackgroundColor = hasData && safeValue > 0 ? backgroundColor : '#e5e7eb';

  const radius = (size - strokeWidth) / 2;
  const circumference = 2 * Math.PI * radius;
  const strokeDasharray = circumference;
  const strokeDashoffset = circumference - (percentage / 100) * circumference;

  return (
    <div
      style={{
        display: 'flex',
        flexDirection: 'column',
        alignItems: 'center',
        cursor: onClick ? 'pointer' : 'default',
        transition: 'transform 0.2s ease',
        transform: isHovered ? 'scale(1.05)' : 'scale(1)',
      }}
      onMouseEnter={() => setIsHovered(true)}
      onMouseLeave={() => setIsHovered(false)}
      onClick={onClick}
    >
      <div style={{ position: 'relative', marginBottom: 'var(--sap-space-sm)' }}>
        <svg width={size} height={size} style={{ transform: 'rotate(-90deg)' }}>
          <circle
            cx={size / 2}
            cy={size / 2}
            r={radius}
            fill='none'
            stroke={displayBackgroundColor}
            strokeWidth={strokeWidth}
          />
          <circle
            cx={size / 2}
            cy={size / 2}
            r={radius}
            fill='none'
            stroke={displayColor}
            strokeWidth={strokeWidth}
            strokeDasharray={strokeDasharray}
            strokeDashoffset={strokeDashoffset}
            strokeLinecap='round'
            style={{
              transition: 'stroke-dashoffset 0.5s ease-in-out',
              filter: isHovered ? 'drop-shadow(0 0 8px rgba(0,0,0,0.2))' : 'none',
            }}
          />
        </svg>
        <div
          style={{
            position: 'absolute',
            top: '50%',
            left: '50%',
            transform: 'translate(-50%, -50%)',
            textAlign: 'center',
          }}
        >
          <div
            style={{
              fontSize: 'var(--sap-font-header-3)',
              fontWeight: 'var(--auth-font-bold)',
              color: hasData && safeValue > 0 ? 'var(--auth-gray-900)' : '#6b7280',
            }}
          >
            {centerText || '0'}
          </div>
          <div
            style={{
              fontSize: 'var(--sap-font-caption)',
              color: hasData && safeValue > 0 ? 'var(--auth-gray-600)' : '#9ca3af',
            }}
          >
            {isNaN(percentage) ? '0' : percentage.toFixed(0)}%
          </div>
        </div>
      </div>
      <div
        style={{
          fontSize: 'var(--sap-font-body)',
          fontWeight: 'var(--auth-font-semibold)',
          color: 'var(--auth-gray-900)',
          textAlign: 'center',
        }}
      >
        {label}
      </div>
    </div>
  );
};

export interface LineChartProps {
  data: number[];
  width?: number;
  height?: number;
  color?: string;
  label: string;
}

export const LineChart: React.FC<LineChartProps> = ({
  data,
  width = 300,
  height = 120,
  color = 'var(--auth-primary)',
  label,
}) => {
  const [hoveredPoint, setHoveredPoint] = useState<number | null>(null);

  const safeData = data.filter(d => !isNaN(d) && isFinite(d));
  if (safeData.length === 0) {
    return (
      <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center' }}>
        <div
          style={{
            fontSize: 'var(--sap-font-body)',
            fontWeight: 'var(--auth-font-semibold)',
            color: 'var(--auth-gray-900)',
            marginBottom: 'var(--sap-space-sm)',
          }}
        >
          {label}
        </div>
        <div
          style={{
            width: width,
            height: height,
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            backgroundColor: 'var(--sap-background-2)',
            borderRadius: 'var(--sap-border-radius)',
            color: 'var(--auth-gray-600)',
            fontSize: 'var(--sap-font-body)',
          }}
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

  const pathData = points
    .map((point, index) => `${index === 0 ? 'M' : 'L'} ${point.x} ${point.y}`)
    .join(' ');

  return (
    <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center' }}>
      <div
        style={{
          fontSize: 'var(--sap-font-body)',
          fontWeight: 'var(--auth-font-semibold)',
          color: 'var(--auth-gray-900)',
          marginBottom: 'var(--sap-space-sm)',
        }}
      >
        {label}
      </div>
      <svg
        width={width}
        height={height}
        style={{
          overflow: 'visible',
          backgroundColor: 'white',
          borderRadius: 'var(--sap-border-radius)',
        }}
      >
        <defs>
          <pattern id='grid' width='40' height='20' patternUnits='userSpaceOnUse'>
            <path
              d='M 40 0 L 0 0 0 20'
              fill='none'
              stroke='var(--sap-border-color)'
              strokeWidth='0.5'
              opacity='0.2'
            />
          </pattern>
        </defs>
        <rect width={width} height={height} fill='white' />
        <rect width={width} height={height} fill='url(#grid)' />

        <path
          d={`${pathData} L ${points[points.length - 1].x} ${height - 20} L 20 ${height - 20} Z`}
          fill={color}
          fillOpacity='0.1'
        />

        <path
          d={pathData}
          fill='none'
          stroke={color}
          strokeWidth='3'
          strokeLinecap='round'
          strokeLinejoin='round'
        />

        {points.map((point, index) => (
          <circle
            key={index}
            cx={point.x}
            cy={point.y}
            r={hoveredPoint === index ? 6 : 4}
            fill={color}
            stroke='white'
            strokeWidth='2'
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
              width='40'
              height='25'
              fill='var(--auth-gray-900)'
              rx='4'
              opacity='0.9'
            />
            <text
              x={points[hoveredPoint].x}
              y={points[hoveredPoint].y - 18}
              textAnchor='middle'
              fill='white'
              fontSize='12'
              fontWeight='bold'
            >
              {points[hoveredPoint].value}
            </text>
          </g>
        )}
      </svg>
    </div>
  );
};

export interface BarChartProps {
  data: number[];
  width?: number;
  height?: number;
  colors?: string[];
  label: string;
}

export const BarChart: React.FC<BarChartProps> = ({
  data,
  width = 300,
  height = 120,
  colors = ['var(--sap-success)', 'var(--sap-warning)', 'var(--sap-error)'],
  label,
}) => {
  const [hoveredBar, setHoveredBar] = useState<number | null>(null);

  const safeData = data.filter(d => !isNaN(d) && isFinite(d));
  if (safeData.length === 0) {
    return (
      <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center' }}>
        <div
          style={{
            fontSize: 'var(--sap-font-body)',
            fontWeight: 'var(--auth-font-semibold)',
            color: 'var(--auth-gray-900)',
            marginBottom: 'var(--sap-space-sm)',
          }}
        >
          {label}
        </div>
        <div
          style={{
            width: width,
            height: height,
            display: 'flex',
            alignItems: 'center',
            justifyContent: 'center',
            backgroundColor: 'var(--sap-background-2)',
            borderRadius: 'var(--sap-border-radius)',
            color: 'var(--auth-gray-600)',
            fontSize: 'var(--sap-font-body)',
          }}
        >
          No data available
        </div>
      </div>
    );
  }

  const max = Math.max(...safeData) || 1;
  const barWidth = (width - 40) / safeData.length - 4;

  return (
    <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center' }}>
      <div
        style={{
          fontSize: 'var(--sap-font-body)',
          fontWeight: 'var(--auth-font-semibold)',
          color: 'var(--auth-gray-900)',
          marginBottom: 'var(--sap-space-sm)',
        }}
      >
        {label}
      </div>
      <svg
        width={width}
        height={height}
        style={{ backgroundColor: 'white', borderRadius: 'var(--sap-border-radius)' }}
      >
        <rect width={width} height={height} fill='white' />
        {safeData.map((value, index) => {
          const barHeight = (value / max) * (height - 40);
          const x = 20 + index * (barWidth + 4);
          const y = height - 20 - barHeight;
          const color = colors[index % colors.length];

          return (
            <g key={index}>
              <rect
                x={x}
                y={y}
                width={barWidth}
                height={barHeight}
                fill={color}
                rx='2'
                style={{
                  cursor: 'pointer',
                  opacity: hoveredBar === index ? 0.8 : 1,
                  transition: 'opacity 0.2s ease',
                }}
                onMouseEnter={() => setHoveredBar(index)}
                onMouseLeave={() => setHoveredBar(null)}
              />
              {hoveredBar === index && (
                <>
                  <rect
                    x={x + barWidth / 2 - 15}
                    y={y - 25}
                    width='30'
                    height='20'
                    fill='var(--auth-gray-900)'
                    rx='4'
                    opacity='0.9'
                  />
                  <text
                    x={x + barWidth / 2}
                    y={y - 10}
                    textAnchor='middle'
                    fill='white'
                    fontSize='12'
                    fontWeight='bold'
                  >
                    {value}
                  </text>
                </>
              )}
            </g>
          );
        })}
      </svg>
    </div>
  );
};
