# Transport Officer Dashboard - Reorganization Plan

## New Layout Structure

### 1. **Header Section** (Top)
- Page title: "Transport Operations Dashboard"
- Auto-refresh toggle
- Last updated timestamp
- Quick filters (if needed)

### 2. **Critical Metrics Row** (Hero Section)
```
[Total Fleet] [Available] [In Use] [Maintenance]
   319         68 (21%)    10 (3%)    93 (29%)
```
- Large, prominent cards
- Color-coded: Blue, Green, Orange, Red
- Click to filter/navigate

### 3. **Fleet Health Overview** (2-column grid)
```
┌─────────────────────────────┬─────────────────────────────┐
│  Fleet Status Dashboard     │  Driver Availability        │
│  - Vehicle Health: ✓/✗      │  - Available: 17            │
│  - Driver Status: ✓/✗       │  - Assigned: 29             │
│  - Operations: ✓/✗          │  - License Issues: 5        │
│  - Approvals: ✓/✗           │  [View All Drivers]         │
└─────────────────────────────┴─────────────────────────────┘
```

### 4. **Operational Insights** (3-column grid)
```
┌──────────────────┬──────────────────┬──────────────────┐
│ Active           │ Pending          │ Maintenance      │
│ Assignments      │ Approvals        │ Schedule         │
│                  │                  │                  │
│ 10 Active        │ 0 Pending        │ 0 Due            │
│ [View Details]   │ [Review]         │ [Schedule]       │
└──────────────────┴──────────────────┴──────────────────┘
```

### 5. **Trends & Analytics** (Full width, 3 charts side-by-side)
```
┌─────────────────────────────────────────────────────────┐
│  Fleet Utilization  │  Maintenance   │  Assignments    │
│  (7 Days)           │  (7 Days)      │  (7 Days)       │
│  [Line Chart]       │  [Bar Chart]   │  [Area Chart]   │
└─────────────────────────────────────────────────────────┘
```

### 6. **Recent Activity & Quick Actions** (2-column)
```
┌─────────────────────────────┬─────────────────────────────┐
│  Recent Requests            │  Quick Actions              │
│  - Request #1               │  [+ New Assignment]         │
│  - Request #2               │  [📊 View Reports]          │
│  - Request #3               │  [🚗 Manage Vehicles]       │
│  [View All]                 │  [👥 Manage Drivers]        │
└─────────────────────────────┴─────────────────────────────┘
```

## Design Principles

1. **Visual Hierarchy**
   - Most important metrics at top (hero cards)
   - Supporting details in middle
   - Actions and recent activity at bottom

2. **Color Coding**
   - Blue: Informational (total counts)
   - Green: Positive/Available
   - Orange: Warning/Attention needed
   - Red: Critical/Issues
   - Gray: Neutral/No data

3. **Information Density**
   - Remove redundant labels
   - Use icons for quick recognition
   - Show percentages alongside absolute numbers
   - Group related metrics together

4. **Consistency**
   - Same card style throughout
   - Consistent spacing (16px/24px grid)
   - Uniform typography scale
   - Predictable interaction patterns

5. **Actionability**
   - Every metric card is clickable
   - Clear call-to-action buttons
   - Quick access to common tasks
   - Contextual navigation

## Implementation Priority

1. ✅ Hero metrics cards (Critical)
2. ✅ Fleet health status (High)
3. ✅ Operational insights (High)
4. ✅ Charts and trends (Medium)
5. ✅ Recent activity (Medium)
6. ✅ Quick actions (Low - already exists)
