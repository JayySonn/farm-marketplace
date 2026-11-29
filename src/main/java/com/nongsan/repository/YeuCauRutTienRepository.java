package com.nongsan.repository;

import com.nongsan.entity.YeuCauRutTien;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.stereotype.Repository;

import java.util.List;

@Repository
public interface YeuCauRutTienRepository extends JpaRepository<YeuCauRutTien, Integer> {
    List<YeuCauRutTien> findByMaNDOrderByNgayYeuCauDesc(Integer maND);

    @Query("SELECT y FROM YeuCauRutTien y LEFT JOIN FETCH y.nguoiDung ORDER BY y.ngayYeuCau DESC")
    List<YeuCauRutTien> findAllWithNguoiDungOrderByNgayYeuCauDesc();

    List<YeuCauRutTien> findAllByOrderByNgayYeuCauDesc();

    long countByTrangThai(Integer trangThai);
}
