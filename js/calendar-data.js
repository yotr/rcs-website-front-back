const calendarData = {
    months: [
        {
            id: 'AUGUST',
            name: 'AUGUST',
            image: 'img/calendar/august.jpg',
            events: [
                { date: '26', title: 'New Staff Day', time: 'All Day' },
                { date: '27', title: 'Staff PD & Orientation', time: 'All Day' },
            ]
        },
        {
            id: 'SEPTEMBER',
            name: 'SEPTEMBER',
            image: 'img/calendar/september.jpg',
            events: [
                { date: '5', title: 'Cultural Day', time: '9:00 AM - 1:00 PM' },
                { date: '14', title: 'Valentine\'s Day Celebration', time: '10:00 AM - 12:00 PM' },
                { date: '21', title: 'Mid-Term Break', time: 'All Day' }
            ]
        },
        {
            id: 'OCTOBER',
            name: 'OCTOBER',
            image: 'img/calendar/october.jpg',
            events: [
                { date: '26', title: 'New Staff Day', time: 'All Day' },
                { date: '27', title: 'Staff PD & Orientation', time: 'All Day' },
            ]
        },
        {
            id: 'NOVEMBER',
            name: 'NOVEMBER',
            image: 'img/calendar/november.jpg',
            events: [
                { date: '26', title: 'New Staff Day', time: 'All Day' },
                { date: '27', title: 'Staff PD & Orientation', time: 'All Day' },
            ]
        },
        {
            id: 'DECEMBER',
            name: 'DECEMBER',
            image: 'img/calendar/december.jpg',
            events: [
                { date: '26', title: 'New Staff Day', time: 'All Day' },
                { date: '27', title: 'Staff PD & Orientation', time: 'All Day' },
            ]
        },
        {
            id: 'JANUARY',
            name: 'JANUARY',
            image: 'img/calendar/january.jpg',
            events: [
                { date: '26', title: 'New Staff Day', time: 'All Day' },
                { date: '27', title: 'Staff PD & Orientation', time: 'All Day' },
            ]
        },
        {
            id: 'FEBRUARY',
            name: 'FEBRUARY',
            image: 'img/calendar/february.jpg',
            events: [
                { date: '26', title: 'New Staff Day', time: 'All Day' },
                { date: '27', title: 'Staff PD & Orientation', time: 'All Day' },
            ]
        },
                {
            id: 'MARCH',
            name: 'MARCH',
            image: 'img/calendar/march.jpg',
            events: [
                { date: '26', title: 'New Staff Day', time: 'All Day' },
                { date: '27', title: 'Staff PD & Orientation', time: 'All Day' },
            ]
        },
        {
            id: 'APRIL',
            name: 'APRIL',
            image: 'img/calendar/april.jpg',
            events: [
                { date: '26', title: 'New Staff Day', time: 'All Day' },
                { date: '27', title: 'Staff PD & Orientation', time: 'All Day' },
            ]
        },
        {
            id: 'MAY',
            name: 'MAY',
            image: 'img/calendar/may.jpg',
            events: [
                { date: '26', title: 'New Staff Day', time: 'All Day' },
                { date: '27', title: 'Staff PD & Orientation', time: 'All Day' },
            ]
        },
        {
            id: 'JUNE',
            name: 'JUNE',
            image: 'img/calendar/june.jpg',
            events: [
                { date: '26', title: 'New Staff Day', time: 'All Day' },
                { date: '27', title: 'Staff PD & Orientation', time: 'All Day' },
            ]
        },


    ],
    
    getMonthById: function(id) {
        return this.months.find(month => month.id === id) || null;
    }
};
