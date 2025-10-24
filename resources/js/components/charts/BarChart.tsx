import React, { useState } from 'react';

interface BarChartData {
  label: string;
  value: number;
  percentage: number;
  color: string;
}

interface BarChartProps {
  data: BarChartData[] | number[];
  width?: number;
  height?: number;
  colors?: string[];
  label?: string;
  showLabels?: boolean;
  onClick?: (item?: BarChartData) => void;
}

const BarChart: React.FC<BarChartProps> = ({ 
  data, 
  width = 300, 
  height = 120, 
  colors = ['var(--sap-success)', 'var(--sap-warning)', 'var(--sap-error)'],
  label,
  showLabels = false,
  onClick
}) => {
  const [hoveredBar, setHoveredBar] = useState<number | null>(null);
  
  // Normalize data to BarChartData format
  const normalizedData: BarChartData[] = Array.isArray(data) && data.length > 0 && typeof data[0] === 'object' 
    ? data as BarChartData[]
    : (data as number[]).map((value, index) => ({
        label: `Item ${index + 1}`,
        value,
        percentage: 0, // Will be calculated below
        color: colors[index % colors.length]
      }));

  // Handle edge cases and filter out invalid data
  const safeData = normalizedData.filter(d => !isNaN(d.value) && isFinite(d.value));
  if (safeData.length === 0) {
    return (
      <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center' }}>
        {label && (
          <div style={{
            fontSize: 'var(--sap-font-body)',
            fontWeight: 'var(--auth-font-semibold)',
            color: 'var(--auth-gray-900)',
            marginBottom: 'var(--sap-space-sm)'
          }}>
            {label}
          </div>
        )}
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
        onClick={() => onClick && onClick()}
        >
          No data available
        </div>
      </div>
    );
  }
  
  const max = Math.max(...safeData.map(d => d.value)) || 1;
  const barWidth = (width - 40) / safeData.length - 4;

  return (
    <div style={{ display: 'flex', flexDirection: 'column', alignItems: 'center' }}>
      {label && (
        <div style={{
          fontSize: 'var(--sap-font-body)',
          fontWeight: 'var(--auth-font-semibold)',
          color: 'var(--auth-gray-900)',
          marginBottom: 'var(--sap-space-sm)'
        }}>
          {label}
        </div>
      )}
      <svg 
        width={width} 
        height={height} 
        style={{ 
          backgroundColor: 'white', 
          borderRadius: 'var(--sap-border-radius)',
          cursor: onClick ? 'pointer' : 'default'
        }}
      >
        <rect width={width} height={height} fill="white" />
        {safeData.map((item, index) => {
          const barHeight = (item.value / max) * (height - (showLabels ? 60 : 40));
          const x = 20 + index * (barWidth + 4);
          const y = height - (showLabels ? 40 : 20) - barHeight;
          
          return (
            <g key={index}>
              <rect
                x={x}
                y={y}
                width={barWidth}
                height={barHeight}
                fill={item.color}
                rx="2"
                style={{ 
                  cursor: 'pointer',
                  opacity: hoveredBar === index ? 0.8 : 1,
                  transition: 'opacity 0.2s ease'
                }}
                onMouseEnter={() => setHoveredBar(index)}
                onMouseLeave={() => setHoveredBar(null)}
                onClick={() => onClick && onClick(item)}
              />
              {showLabels && (
                <text
                  x={x + barWidth/2}
                  y={height - 25}
                  textAnchor="middle"
                  fill="var(--auth-gray-700)"
                  fontSize="10"
                  fontWeight="500"
                >
                  {item.label}
                </text>
              )}
              {hoveredBar === index && (
                <>
                  <rect
                    x={x + barWidth/2 - 20}
                    y={y - 30}
                    width="40"
                    height="25"
                    fill="var(--auth-gray-900)"
                    rx="4"
                    opacity="0.9"
                  />
                  <text
                    x={x + barWidth/2}
                    y={y - 15}
                    textAnchor="middle"
                    fill="white"
                    fontSize="11"
                    fontWeight="bold"
                  >
                    {item.value}
                  </text>
                  <text
                    x={x + barWidth/2}
                    y={y - 5}
                    textAnchor="middle"
                    fill="white"
                    fontSize="9"
                  >
                    {item.percentage.toFixed(0)}%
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

export default BarChart;