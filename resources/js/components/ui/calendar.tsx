import React, { useState } from 'react';
import { ChevronLeft, ChevronRight } from 'lucide-react';
import { SAPButton } from '@/components/sap/SAPButton';

interface CalendarProps {
  mode?: 'single' | 'multiple' | 'range';
  selected?: Date | Date[] | { from?: Date; to?: Date };
  onSelect?: (date: Date | Date[] | { from?: Date; to?: Date } | undefined) => void;
  className?: string;
  classNames?: {
    months?: string;
    month?: string;
    caption?: string;
    caption_label?: string;
    nav?: string;
    nav_button?: string;
    nav_button_previous?: string;
    nav_button_next?: string;
    table?: string;
    head_row?: string;
    head_cell?: string;
    row?: string;
    cell?: string;
    day?: string;
    day_selected?: string;
    day_today?: string;
    day_outside?: string;
    day_disabled?: string;
    day_range_middle?: string;
    day_hidden?: string;
  };
  showOutsideDays?: boolean;
  initialFocus?: boolean;
}

const Calendar: React.FC<CalendarProps> = ({
  mode = 'single',
  selected,
  onSelect,
  className = '',
  showOutsideDays = true,
  initialFocus = false,
}) => {
  const [currentMonth, setCurrentMonth] = useState(new Date());
  const [selectedDate, setSelectedDate] = useState<Date | undefined>(
    mode === 'single' ? selected as Date | undefined : undefined
  );
  const [selectedRange, setSelectedRange] = useState<{ from?: Date; to?: Date } | undefined>(
    mode === 'range' ? selected as { from?: Date; to?: Date } | undefined : undefined
  );

  const getDaysInMonth = (date: Date) => {
    const year = date.getFullYear();
    const month = date.getMonth();
    const firstDay = new Date(year, month, 1);
    const lastDay = new Date(year, month + 1, 0);
    const daysInMonth = lastDay.getDate();
    const startingDayOfWeek = firstDay.getDay();

    const days = [];
    
    // Add empty cells for days before the first day of the month
    for (let i = 0; i < startingDayOfWeek; i++) {
      days.push(null);
    }
    
    // Add cells for each day of the month
    for (let day = 1; day <= daysInMonth; day++) {
      days.push(new Date(year, month, day));
    }
    
    return days;
  };

  const getMonthName = (date: Date) => {
    return date.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
  };

  const isSameDay = (date1?: Date, date2?: Date) => {
    if (!date1 || !date2) return false;
    return date1.getDate() === date2.getDate() &&
           date1.getMonth() === date2.getMonth() &&
           date1.getFullYear() === date2.getFullYear();
  };

  const isToday = (date?: Date) => {
    if (!date) return false;
    const today = new Date();
    return isSameDay(date, today);
  };

  const isSelected = (date?: Date) => {
    if (!date) return false;
    
    if (mode === 'single') {
      return isSameDay(date, selectedDate);
    }
    
    if (mode === 'range' && selectedRange) {
      if (selectedRange.from && selectedRange.to) {
        const time = date.getTime();
        return time >= selectedRange.from.getTime() && time <= selectedRange.to.getTime();
      }
      if (selectedRange.from) {
        return isSameDay(date, selectedRange.from);
      }
    }
    
    return false;
  };

  const isRangeStart = (date?: Date) => {
    if (mode !== 'range' || !selectedRange?.from || !date) return false;
    return isSameDay(date, selectedRange.from);
  };

  const isRangeEnd = (date?: Date) => {
    if (mode !== 'range' || !selectedRange?.to || !date) return false;
    return isSameDay(date, selectedRange.to);
  };

  const handleDayClick = (date?: Date) => {
    if (!date) return;
    
    if (mode === 'single') {
      setSelectedDate(date);
      onSelect?.(date);
    } else if (mode === 'range') {
      if (!selectedRange?.from || selectedRange.to) {
        // Start new range
        const newRange = { from: date, to: undefined };
        setSelectedRange(newRange);
        onSelect?.(newRange);
      } else {
        // Complete range
        const newRange = { 
          from: selectedRange.from, 
          to: date.getTime() < selectedRange.from.getTime() ? selectedRange.from : date 
        };
        setSelectedRange(newRange);
        onSelect?.(newRange);
      }
    }
  };

  const goToPreviousMonth = () => {
    setCurrentMonth(prev => {
      const newDate = new Date(prev);
      newDate.setMonth(newDate.getMonth() - 1);
      return newDate;
    });
  };

  const goToNextMonth = () => {
    setCurrentMonth(prev => {
      const newDate = new Date(prev);
      newDate.setMonth(newDate.getMonth() + 1);
      return newDate;
    });
  };

  const days = getDaysInMonth(currentMonth);
  const dayNames = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];

  return (
    <div className={`sap-calendar ${className}`}>
      {/* Calendar Header */}
      <div className="sap-calendar-header">
        <SAPButton
          variant="ghost"
          size="sm"
          icon={<ChevronLeft className="h-4 w-4" />}
          onClick={goToPreviousMonth}
          aria-label="Previous month"
        />
        
        <div className="sap-calendar-month">
          {getMonthName(currentMonth)}
        </div>
        
        <SAPButton
          variant="ghost"
          size="sm"
          icon={<ChevronRight className="h-4 w-4" />}
          onClick={goToNextMonth}
          aria-label="Next month"
        />
      </div>

      {/* Day Names */}
      <div className="sap-calendar-day-names">
        {dayNames.map((day) => (
          <div key={day} className="sap-calendar-day-name">
            {day}
          </div>
        ))}
      </div>

      {/* Calendar Grid */}
      <div className="sap-calendar-grid">
        {days.map((date, index) => {
          const isOutside = !date;
          const isCurrentMonth = date && date.getMonth() === currentMonth.getMonth();
          const isDayToday = isToday(date);
          const isDaySelected = isSelected(date);
          const isDayRangeStart = isRangeStart(date);
          const isDayRangeEnd = isRangeEnd(date);
          const isDayInRange = mode === 'range' && selectedRange?.from && date && 
                              selectedRange.to && 
                              date.getTime() > selectedRange.from.getTime() && 
                              date.getTime() < selectedRange.to.getTime();

          return (
            <button
              key={index}
              type="button"
              onClick={() => handleDayClick(date)}
              disabled={isOutside}
              className={`
                sap-calendar-day
                ${isOutside ? 'sap-calendar-day-outside' : ''}
                ${isCurrentMonth ? '' : 'sap-calendar-day-outside-month'}
                ${isDayToday ? 'sap-calendar-day-today' : ''}
                ${isDaySelected ? 'sap-calendar-day-selected' : ''}
                ${isDayRangeStart ? 'sap-calendar-day-range-start' : ''}
                ${isDayRangeEnd ? 'sap-calendar-day-range-end' : ''}
                ${isDayInRange ? 'sap-calendar-day-range-middle' : ''}
                ${isOutside ? 'disabled' : ''}
              `}
              aria-selected={isDaySelected}
              aria-disabled={isOutside}
            >
              {date?.getDate()}
            </button>
          );
        })}
      </div>
    </div>
  );
};

export { Calendar };