package com.nongsan.repository;

import com.nongsan.entity.DanhGia;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;
import org.springframework.stereotype.Repository;

import java.util.List;
import java.util.Optional;

@Repository
public interface DanhGiaRepository extends JpaRepository<DanhGia, Integer> {
    @Query("SELECT d FROM DanhGia d LEFT JOIN FETCH d.nguoiMua " +
           "WHERE d.maNS = :maNS ORDER BY d.ngayDG DESC")
    List<DanhGia> findByMaNSOrderByNgayDGDesc(@Param("maNS") Integer maNS);

    @Query("SELECT d FROM DanhGia d LEFT JOIN FETCH d.nguoiMua ORDER BY d.ngayDG DESC")
    List<DanhGia> findAllByOrderByNgayDGDesc();

    long countByMaNS(Integer maNS);

    Optional<DanhGia> findFirstByMaNguoiMuaAndMaNSAndMaDHOrderByMaDGDesc(
            Integer maNguoiMua, Integer maNS, Integer maDH);

    @Query("SELECT AVG(d.soSao) FROM DanhGia d WHERE d.maNS = :maNS")
    Double getAverageRatingByMaNS(@Param("maNS") Integer maNS);
}
